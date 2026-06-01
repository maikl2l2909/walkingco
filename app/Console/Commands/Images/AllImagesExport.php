<?php

namespace App\Console\Commands\Images;

use App\Models\Image;
use App\Models\Product;
use Illuminate\Config\Repository;
use Illuminate\Console\Command;

class AllImagesExport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'all_images:export {--company_id=}';
    protected $description = 'Export images to archive';
    private CONST FILENAME = 'archive_images_all.zip';
    private $log;

    public function __construct(\App\Services\Logger\ImagesExport $log)
    {
        parent::__construct();
        $this->log = $log;
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle(Repository $config)
    {

        $productImages = Product::whereNotNull('image_1')
            ->where('company_id', (int) $this->option('company_id'))
            ->where('availability', true)
            ->join('images', 'master_products.ip_clsvenstyclr', '=', 'images.clsvenstyclr')
            ->select('images.clsvenstyclr', 'image_1', 'image_2', 'image_3', 'image_4', 'image_5', 'image_6', 'image_7', 'image_8', 'image_9')
            ->get()->keyBy('clsvenstyclr');

        $imagePathDirectory = base_path() . "/storage/img_for_archive/";
        if(!is_dir($imagePathDirectory)) {
            mkdir($imagePathDirectory, 0777, true);
        }
        $uploadPath = $config->get('app.inventory_upload_path');
        $zipFileName = $uploadPath . DIRECTORY_SEPARATOR . self::FILENAME;
        $zip = new \ZipArchive();
        if ($zip->open($zipFileName, \ZIPARCHIVE::CREATE) !== true) {
            exit("Unable to open <$zipFileName>\n");
        }
        foreach ($productImages as $clsvenstyclr => $images) {
            try {
                if(!empty($clsvenstyclr)) {
                    foreach ($images->getAttributes() as $keyImage => $nameImageInDb) {
                        if ($keyImage === 'clsvenstyclr' || empty($nameImageInDb)) continue;
                        $imageUrl = Image::getLink($nameImageInDb, true);
                        $headers = @get_headers($imageUrl);
                        if (preg_match("|200|", $headers[0])) {
                            $image = file_get_contents($imageUrl);
                            $tmp = explode('.', $nameImageInDb);
                            $nameImage = $clsvenstyclr . '_' . substr($keyImage, -1) . '.' . end($tmp);
                            $imagePath = $imagePathDirectory . $nameImage;
                            file_put_contents($imagePath, $image);
                            $zip->addFIle($imagePath, $nameImage);
                        }
                    }
                }
            } catch (\Exception $e) {
                $this->log->error($e->getMessage());
            }
        }
        $zip->close();
        $this->rmRec($imagePathDirectory);
    }

    private function rmRec($path) {
        if (is_file($path)) return unlink($path);
        if (is_dir($path)) {
            foreach(scandir($path) as $p) if (($p != '.') && ($p != '..'))
                $this->rmRec($path . DIRECTORY_SEPARATOR . $p);
            return rmdir($path);
        }
        return false;
    }
}
