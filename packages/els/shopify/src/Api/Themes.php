<?php
namespace Els\Shopify\Api;
use Els\Shopify\Exception\ApiException;

class Themes
{
    private $mainThemeId;

    private $api;

    public function __construct($api)
    {
        $this->api = $api;
    }

    public function getMainTheme()
    {
        $mainTheme = null;
        $themes = $this->api->get('themes');
        foreach ($themes as $theme) {
            if ($theme->role == 'main') {
                $mainTheme = $theme;
                break;
            }
        }

        return $mainTheme;
    }

    public function getMainThemeId()
    {
        if (empty($this->mainThemeId)) {
            $mainTheme = $this->getMainTheme();
            if(!$mainTheme) throw new ApiException('Active theme was not detected');
            $this->mainThemeId = $mainTheme->id;
        }

        return $this->mainThemeId;
    }

    public function getAsset($key)
    {
        return $this->api->get(
            'themes/'.$this->getMainThemeId().'/assets', array('asset' => array('key' => $key))
        );
    }

    public function uploadAsset($key, $value, $backupKey = '')
    {
        if($backupKey){
            $this->copyAsset($key, $backupKey);
        }
        return $this->api->put(
            'themes/'.$this->getMainThemeId().'/assets', array('asset' => array('key' => $key, 'value' => $value))
        );
    }

    public function copyAsset($sourceName, $copyToName)
    {
        return $this->api->put(
            'themes/'.$this->getMainThemeId().'/assets',array('asset' => array('key' => $copyToName,'source_key' => $sourceName))
        );
    }

    public function removeAsset($key)
    {
        return $this->api->delete(
            'themes/'.$this->getMainThemeId().'/assets', array('asset' => array('key' => $key))
        );
    }

    public function includeSnippetBefore($templateName,$snippetName,$before = '',$backupKey = '')
    {
        $asset = $this->getAsset($templateName);
        if(empty($asset->value))
            throw new ApiException('The snippet was not included.');
        $codeToInclude = "{% include '".$snippetName."' %}";
        if(strpos($asset->value,$codeToInclude)===false){
            if($before){
                //todo add end line symbols
                $content = str_replace($before,$codeToInclude."\n".$before,$asset->value);
            }else{
                $content = $codeToInclude."\n".$asset->value;
            }
            return $this->uploadAsset($templateName,$content,$backupKey);
        }else{
            return true;
        }
    }
}