<?php

namespace App\Console\Commands\Images;

use App\Models\Image;
use App\Models\Product;
use App\Models\Variant;
use App\Services\Logger\ImageLogger;
use App\Services\S3;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;
use ZipArchive;
use Carbon\Carbon;
use App\Models\ChangesLog;

class ImagesImport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'images:import {file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import images to s3 and save their paths to DB';

    private const AVAILABLE_EXTENSION = ['jpg', 'jpeg', 'png'];

    private $uploadAllImages = false;

    /**
     * Execute the console command.
     * @param S3 $s3
     * @param Repository $config
     * @param ImageLogger $log
     * @param ZipArchive $zip
     * @return mixed
     */
    public function handle(S3 $s3, Repository $config, ImageLogger $log, ZipArchive $zip)
    {
        $uploadPath = $config->get('app.inventory_upload_path').DIRECTORY_SEPARATOR.$this->argument('file');
        $imagesDir = $config->get('app.inventory_upload_path').DIRECTORY_SEPARATOR.'import_images';

        if ($this->argument('file') === 'archive_images_all.zip') { // import images by clsvenstyclr name
            $this->uploadAllImages = true;
        }

        if(file_exists($uploadPath)) {
            $res = $zip->open($uploadPath);
            if ($res === true) {
                $zip->extractTo($imagesDir);
                $zip->close();

                $images = scandir($imagesDir);
                $updatedProducts = [];
                foreach ($images as $image) {
                    try {
                        [$fileName, $extension] = explode('.', $image);
                        if (isset($extension)
                            && ! in_array($extension, self::AVAILABLE_EXTENSION)
                        ) {
                            continue;
                        }

                        if ($this->uploadAllImages) {
                            $ipClsvenstyclrParts = explode('_', $fileName);
                            $ipClsvenstyclr = $ipClsvenstyclrParts[0];
                            $imageNumber = $ipClsvenstyclrParts[1];
                        } else {
                            $ipClsvenstyclrParts = explode('-', $fileName);
                            $countParts = count($ipClsvenstyclrParts);

                            $upc = null;
                            $ipClsvenstyclr = null;
                            if ($countParts > 3) {
                                $imageNumber = 1;
                                if (isset($ipClsvenstyclrParts[4])) {
                                    $imageNumber = $ipClsvenstyclrParts[4];
                                }
                                $ipClsvenstyclr = $ipClsvenstyclrParts[0]
                                    .$ipClsvenstyclrParts[1].$ipClsvenstyclrParts[2]
                                    .$ipClsvenstyclrParts[3];
                            } elseif ($countParts === 2 || $countParts === 1) {
                                $imageNumber = $countParts === 2 ? $ipClsvenstyclrParts[1] : 1;
                                $incorrectUPCLength = 12;
                                $upc = strlen($ipClsvenstyclrParts[0]) == $incorrectUPCLength ? '00'.$ipClsvenstyclrParts[0] : $ipClsvenstyclrParts[0];
                            } else {
                                throw new \Exception('Clsvenstyclr or UPC was not extracted');
                            }
                        }

                        if (isset($ipClsvenstyclr)) {
                            if ($this->uploadAllImages) {
                                $product = Product::getProductByClsvenstyclr($ipClsvenstyclr);
                            } else {
                                $product = Product::getByIpClsvenstyclr($ipClsvenstyclr);
                            }
                            if (!$product) {
                                throw new \Exception('Product not found.');
                            }
                        }

                        if (isset($upc)) {
                            $variant = Variant::getProductByUPC($upc);
                            if ($variant) {
                                $ipClsvenstyclr = $variant->ip_clsvenstyclr;
                            } else {
                                throw new \Exception('Product not found.');
                            }
                        }

                        /** @var Image $productImage */
                        $productImage
                            = Image::getImageByClsvenstyclr($ipClsvenstyclr);
                        $imageName = 'images/'.$ipClsvenstyclr.DIRECTORY_SEPARATOR
                            .$image;
                        $pathFromS3 = $s3->upload($imagesDir.DIRECTORY_SEPARATOR
                            .$image, $imageName);
                        if ($pathFromS3
                            || strpos($pathFromS3, $imageName) !== false
                        ) {
                            if ($productImage) {
                                $productImage->updateImage($imageNumber,
                                    $imageName);
                            } else {
                                Image::createImage($imageName, $ipClsvenstyclr);
                            }

                            if (!in_array($ipClsvenstyclr, $updatedProducts)) {
                                ChangesLog::insert([
                                    'ids'        => $ipClsvenstyclr,
                                    'user_id'    => null,
                                    'table_name' => 'images'
                                ]);
                                $updatedProducts[] = $ipClsvenstyclr;
                            }

                            Product::updateProductTimeByIpClsvenstyclr($ipClsvenstyclr);
                        } else {
                            throw new \Exception('Error uploading on S3 platform');
                        }
                    } catch (\Exception $e) {
                        $message = 'The image '.$image.' has not been updated.';
                        $log->error($message,
                            ['Error message: '.$e->getMessage()]);
                    }
                }

                self::deleteTempFiles($imagesDir);
                self::renameFile($uploadPath);
            } else {
                $message = 'Error opening archive. Error code: '.$res;
                $log->error($message);
            }
        } else {
            $message = 'File '.$uploadPath.' not found';
            $log->error($message);
        }
    }

    private static function renameFile($oldName) {
        $ending = preg_replace("/[^,.0-9]/", '', Carbon::now()->toDateTimeString());
        $newName = $oldName.'.'.$ending;
        rename($oldName, $newName);
    }

    private static function deleteTempFiles($imagesDir) {
            if ( file_exists( $imagesDir ) AND is_dir( $imagesDir ) ) {
                $dir = opendir($imagesDir);
                while ( false !== ( $element = readdir( $dir ) ) ) {
                    if ( $element != '.' AND $element != '..' )  {
                        $tmp = $imagesDir . '/' . $element;
                        chmod( $tmp, 0777 );
                        if ( is_dir( $tmp ) ) {
                            self::deleteTempFiles( $tmp );
                        } else {
                            unlink( $tmp );
                        }
                    }
                }

                closedir($dir);
                if ( file_exists( $imagesDir ) ) {
                    rmdir( $imagesDir );
                }
            }
    }
}
