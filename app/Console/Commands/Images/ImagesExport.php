<?php

namespace App\Console\Commands\Images;

use App\Models\Image;
use App\Models\Product;
use Illuminate\Console\Command;

class ImagesExport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'images:export {--company_id=}';

    protected $description = 'Export images to archive';

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $nameImages = Product::whereNotNull('image_1')
            ->where('company_id', (int) $this->option('company_id'))
            ->join('images', 'master_products.ip_clsvenstyclr', '=', 'images.clsvenstyclr')
            ->select('images.clsvenstyclr', 'image_1')
            ->pluck('images.clsvenstyclr', 'image_1');

        $imagePathDirectory = base_path() . "/storage/img_for_archive/";
        if(!is_dir($imagePathDirectory)) {
            mkdir($imagePathDirectory, 0777, true);
        }
        $zipFileName = base_path() . '/storage/archive_images.zip';
        $zip = new \ZipArchive();
        if ($zip->open($zipFileName, \ZIPARCHIVE::CREATE) !== true) {
            exit("Unable to open <$zipFileName>\n");
        }
        foreach ($nameImages as $nameImage => $clsvenstyclr) {
            if(!empty($nameImage)) {
                $imageUrl = Image::getLink($nameImage, true);
                $headers = @get_headers($imageUrl);
                if(preg_match("|200|", $headers[0])) {
                    $image = file_get_contents($imageUrl);
                    $nameImage =
                        strpos($nameImage, '/')
                            ? substr($nameImage, strrpos($nameImage, '/') + 1, strlen($nameImages))
                            : $nameImage;
                    $imagePath = $imagePathDirectory . $nameImage;
                    file_put_contents($imagePath, $image);
                    $zip->addFIle($imagePath, $this->getNameImageFromClsvenstyclr($clsvenstyclr, $nameImage));
                }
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

    private function getNameImageFromClsvenstyclr($clsvenstyclr, $nameImage)
    {
        $classId = substr($clsvenstyclr, 0, 4);
        $vendorId = substr($clsvenstyclr, strlen($classId), 5);
        $styleId = substr($clsvenstyclr, strlen($vendorId) + strlen($classId), 4);
        $coloId = substr($clsvenstyclr, strlen($vendorId) + strlen($classId) + strlen($styleId));
        $format = strpos($nameImage, '.') ? substr($nameImage, strpos($nameImage, '.')) : '.jpg';
        $nameImagFromClsvenstyclr = $classId . '-' . $vendorId . '-' . $styleId . '-' . $coloId . '-1' . $format;
        return $nameImagFromClsvenstyclr;
    }
}
