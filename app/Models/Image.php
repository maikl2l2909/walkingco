<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Backpack\CRUD\CrudTrait;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Class Image
 *
 * @package App\Models
 * @property $clsvenstyclr
 * @property $image_1
 * @property $image_2
 * @property $image_3
 * @property $image_4
 * @property $image_5
 * @property $image_6
 * @property $image_7
 * @property $image_8
 * @property $image_9
 * @property $updated_at
 */
class Image extends Model
{
    use CrudTrait, Importable;

    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    protected $table = 'images';
    protected $primaryKey = 'id';
    // public $timestamps = false;
    // protected $guarded = ['id'];
//    protected $fillable = [];
    // protected $hidden = [];
    // protected $dates = [];
    protected static $unguarded = true;
    const CREATED_AT = null;

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    private static function getRowData($item)
    {
        return [
            'clsvenstyclr' => $item['clsvenstyclr'],
            'image_1'      => $item['image_1'],
            'image_2'      => $item['image_2'],
            'image_3'      => $item['image_3'],
            'image_4'      => $item['image_4'],
            'image_5'      => $item['image_5'],
            'image_6'      => $item['image_6'],
            'image_7'      => $item['image_7'],
            'image_8'      => $item['image_8'],
            'image_9'      => $item['image_9'],
        ];
    }

    private static function getFirstImageRowData($item) {
        return [
            'clsvenstyclr' => $item['clsvenstyclr'],
            'location'      => $item['location']
        ];
    }

    private static function getUniqueRowData($item)
    {
        return [
            'clsvenstyclr'  => $item['clsvenstyclr'],
        ];
    }

    public function getId()
    {
        return $this->clsvenstyclr;
    }

    public static function getImageByProductId($id)
    {
        $image = self::from('images as i')
            ->select('i.*')
            ->join('master_products as mp', 'i.clsvenstyclr', '=', 'mp.ip_clsvenstyclr')
            ->where('mp.id', $id)
            ->first();

        if (!$image) {
            $image = new Image();
            $image->clsvenstyclr = Product::getIpClsvenstyclrById($id);
            $columns = Schema::getColumnListing('images');
            foreach ($columns as $column) {
                if (strpos($column, 'image') !== false) {
                    $image->{$column} = '';
                }
            }
        }

        return $image;
    }

    public static function getBaseUrlS3($isForStoreFront = false)
    {
        if ($isForStoreFront) {
            $base = 'https://s3.';
        } else {
            $base = '//s3.';
        }
        return $base.env('AWS_DEFAULT_REGION').'.amazonaws.com/'.env('AWS_BUCKET').'/';
    }

    public static function getBaseUrlAzureS3($isForStoreFront = false)
    {
        if ($isForStoreFront) {
            $base = 'https://s3.';
        } else {
            $base = '//s3.';
        }
        return $base.env('AWS_DEFAULT_REGION').'.amazonaws.com/'.env('AWS_BUCKET_AZURE');
    }

    private static function getBaseUrlMsecnd($isForStoreFront = false)
    {
        if ($isForStoreFront) {
            $base = 'https://az603552.vo.msecnd.net';
        } else {
            $base = '//az603552.vo.msecnd.net';
        }

        return $base;
    }

    public static function prepareImagesLink(array $product)
    {
        for ($i = 1; $i < 10; $i++) {
           $product = self::makeImageLink($product, 'image_'.$i);
        }
        return self::makeImageLink($product, 'variant_image');
    }

    private static function makeImageLink($product, $imageName) {
        if (strpos($product[$imageName], 'images/') !== false) {
            $product[$imageName] = self::getBaseUrlS3().$product[$imageName];
        } elseif (strpos($product[$imageName], '/images-prod/products') !== false) {
            $product[$imageName] = self::getBaseUrlMsecnd().$product[$imageName];
        } elseif (!empty($product[$imageName])) {
            $product[$imageName] = 'http://twcimg.azurewebsites.net/Zoom?file='.$product[$imageName];
        }
        return $product;
    }

    public static function getImageLink($product, $imageName, $isForStoreFront = false)
    {
        if (strpos($product[$imageName], 'images/') !== false) {
            return self::getBaseUrlS3($isForStoreFront).$product[$imageName];
        } elseif (strpos($product[$imageName], '/images-prod/products') !== false) {
            return self::getBaseUrlAzureS3($isForStoreFront).'/twc'.$product[$imageName];
        } elseif (!empty($product[$imageName])) {
            return self::getBaseUrlAzureS3($isForStoreFront).'/twc/zoom/'.$product[$imageName];
            //return 'http://twcimg.azurewebsites.net/Zoom?file='.$product[$imageName];
        }
    }

    public static function getLink($imageName, $isForStoreFront = false)
    {
        if (strpos($imageName, 'images/') !== false) {
            return self::getBaseUrlS3($isForStoreFront).$imageName;
        } elseif (strpos($imageName, '/images-prod/products') !== false) {
            return self::getBaseUrlAzureS3($isForStoreFront).'/twc'.$imageName;
        } elseif (!empty($imageName)) {
            return self::getBaseUrlAzureS3($isForStoreFront).'/twc/zoom/'.$imageName;
            //return 'http://twcimg.azurewebsites.net/Zoom?file='.$imageName;
        }
    }

    public static function importFirstImages($rows) {
        $data = [];
        $ids  = [];
        foreach ($rows->getRecords() as $item) {
            try{
                $row = self::getFirstImageRowData($item);
                if(!empty($row['clsvenstyclr'])) {
                    $image = self::where('clsvenstyclr', '=', $row['clsvenstyclr'])->first();
                    $path = str_replace('https://az603552.vo.msecnd.net', '', trim($row['location']));

                    if($image) {
                        if($image->image_1 !== $path) {
                            $image->image_1 = $path;
                            $image->updated_at = Carbon::now();
                            $image->save();
                            Product::updateProductTime($row['clsvenstyclr']);
                        }
                    } else {
                        $data[] = [
                            'clsvenstyclr' => $row['clsvenstyclr'],
                            'image_1' => $path,
                            'updated_at' => Carbon::now()
                        ];
                        Product::updateProductTime($row['clsvenstyclr']);
                    }
                }

            }catch (\Exception $e){
                Log::error('Row import '.$item.' failed: '. $e->getMessage());
            }
        }
        if($data){
            self::insert($data);
        }

        return $ids;
    }

    public function setImage($field, $value)
    {
        $this->{$field} = $value;

        return $this;
    }

    public function setClsvenstyclr($clsvenstyclr)
    {
        $this->clsvenstyclr = $clsvenstyclr;
    }

    public function getClsvenstyclr()
    {
        return $this->clsvenstyclr;
    }

    public static function getImageByClsvenstyclr($clsvenstyclr) {
        return self::where('clsvenstyclr', $clsvenstyclr)
            ->first();
    }

    public function updateImage($imageNumber, $image) {
        if ((int)$imageNumber > 9) {
            return;
        }
        $name = 'image_'.$imageNumber;
        $this->{$name}= $image;
        $this->updated_at = Carbon::now();
        $this->save();
    }

    public static function createImage($image, $clsvenstyclr) {
        return self::insertGetId(
            ['clsvenstyclr' => $clsvenstyclr,
             'image_1'      => $image,
             'updated_at'   => Carbon::now()
            ]
        );
    }

    public function updateOrder(array $images)
    {
        if (empty($images)) {
            return;
        }

        $sortedImages = [];
        foreach ($images as $index => $image) {
            $imageName = null;
            for($i = 1; $i < 10; $i++) {
                $image = str_replace('%20', ' ', $image);
                if (!empty($this->{'image_'.$i}) && strpos($image, trim($this->{'image_'.$i})) !== false) {
                    $sortedImages[] = trim($this->{'image_'.$i});
                    $this->{'image_'.$i} = '';
                    break;
                }
            }
        }

        foreach ($sortedImages as $index => $image) {
            $this->{'image_'.($index + 1)} = $image;
        }

        $this->save();
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | ACCESORS
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | MUTATORS
    |--------------------------------------------------------------------------
    */
}
