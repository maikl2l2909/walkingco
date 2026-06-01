<?php

namespace App\Services;

use Cviebrock\LaravelElasticsearch\Manager;
use Illuminate\Config\Repository;


class RedirectSearch
{
    private $client;

    private $tagIndex;

    private $collectionIndex;

    private $stUtils;

    public function __construct(Manager $search, Repository $config, StringUtils $stUtils)
    {
        $this->client = $search->connection();
        $this->tagIndex = $config->get('app.els_tag_index');
        $this->collectionIndex = $config->get('app.els_collection_index');
        $this->stUtils = $stUtils;
    }

    public function setTagIndex($index)
    {
        if (strpos($this->tagIndex, '_store_id_') === false) {
            $this->tagIndex .= "_store_id_{$index}";
        }
    }

    public function setCollectionIndex($index)
    {
        if (strpos($this->collectionIndex, '_store_id_') === false) {
            $this->collectionIndex .= "_store_id_{$index}";
        }
    }

    public function indexTags($storeId, array $tags)
    {
        $this->setTagIndex($storeId);
        $existFlag = $this->client->indices()->exists(['index' => $this->tagIndex]);
        if($existFlag) {
            $this->client->indices()->delete([
                'index' => $this->tagIndex
            ]);
        }
        //todo in a bulk
        foreach ($tags as $tag) {
            $this->client->index([
                'index' => $this->tagIndex,
                'type'  => '_doc',
                'id'    => $this->stUtils->slugify($tag['group'].'-'.$tag['name']),
                'body'  => $tag,
            ]);
        }
    }

    public function indexCollections($storeId, array $shopifyCollections)
    {
        $this->setCollectionIndex($storeId);
        $collections = array_map(function ($c){
            $c['clean_handle'] = str_replace('-','_',str_replace(['brand-'], '', $c['handle']));
            switch ($c['handle']){
                case 'mens-shoes':
                    $c['clean_handle'] = 'mens'; break;
                case 'womens-shoes':
                    $c['clean_handle'] = 'womens'; break;
                default:
            }
            return $c;
        },$shopifyCollections);
        $existFlag = $this->client->indices()->exists(['index' => $this->collectionIndex]);
        if($existFlag) {
            $this->client->indices()->delete([
                'index' => $this->collectionIndex
            ]);
        }
        //todo in a bulk
        foreach ($collections as $collection) {
            $this->client->index([
                'index' => $this->collectionIndex,
                'type'  => '_doc',
                'id'    => $collection['handle'],
                'body'  => $collection,
            ]);
        }
    }

    public function resolveCollectionUrl($storeId, string $resolveUrl)
    {
        $this->setCollectionIndex($storeId);
        $this->setTagIndex($storeId);
        $self = $this;
        $oldUrl = str_replace('/c/','', $resolveUrl);
        $parts = explode('-',$oldUrl);
        $keywords = [];
        foreach ($parts as $part){
            if(strpos($part,'w_') ===0
                || strpos($part,'ftb_')===0
            )
                continue;
            $keywords[] = $part; // str_replace('size_','',$part);
        }

        $collection = $this->getCollection($keywords);
        if($collection){
            $handle = $collection['handle'];
        }else{
            $handle = 'all';
        }

        $tags = $this->getTags($keywords);
        $tagStr = '';
        if($tags){
            $tags = $this->removeTagGroupDuplicates($tags);
            $tagStr = array_reduce($tags, function($p,$n) use ($self){
                return $p.($p !== '/' ? '+' : '').$self->stUtils->slugify($n['new_url']);
            },'/');
        }
        return '/collections/'.$handle.$tagStr;
    }

    /**
     * @param        $storeId
     * @param string $resolveUrl
     *
     * @return string
     */
    public function resolveNewCollectionUrl($storeId, string $resolveUrl) : string
    {
        $this->setCollectionIndex($storeId);
        $this->setTagIndex($storeId);
        $self = $this;
        $oldUrl = str_replace('/collections/','', $resolveUrl);
        $parts = explode('%20',$oldUrl);
        $keywords = [];
        foreach ($parts as $part) {
            if (strpos($part, 'w_') === 0 || strpos($part, 'ftb_') === 0) {
                continue;
            }
            if (strpos($part, '/') !== false) {
                $innerParts = explode('/', $part);

                foreach ($innerParts as $innerPart) {
                    $words = explode('_', $innerPart);
                    $keywords[] = array_pop($words);
                }
                continue;
            }

            $words = explode('_', $part );
            $keywords[] = array_pop($words);
        }

        $collection = $this->getCollection($keywords);
        if($collection){
            $handle = $collection['handle'];
        }else{
            $handle = 'all';
        }

        $tags = $this->getTags($keywords);
        $tagStr = '';
        if($tags){
            $tags = $this->removeTagGroupDuplicates($tags);
            $tagStr = array_reduce($tags, function($p,$n) use ($self){
                return $p.($p !== '/' ? '+' : '').$self->stUtils->slugify($n['new_url']);
            },'/');
        }

        return '/collections/'.$handle.$tagStr;
    }

    private function removeTagGroupDuplicates(array $tags = [])
    {
        $filteredTags = [];
        for ($i = 0; $i< count($tags); $i++){
            $dup = false;
            for($j=$i-1; $j >=0; $j--){
                if($tags[$i]['group'] === $tags[$j]['group']){
                    $dup = true;
                }
            }
            if(!$dup){
                $filteredTags[] = $tags[$i];
            }
        }
        return $filteredTags;
    }

    private function getCollection(array $keywords, $minScore = null)
    {
        if(!$keywords)
            return null;
        $query = [
            'index' => $this->collectionIndex,
            'body'  => [
                'size' => 1,
                'query' => [
                    'bool' => [
                        'should' => []
                    ]

                    /*'match' => [
                        'handle' => [
                            'query' => $url
                        ],
                    ],*/

                ]
            ],
        ];
        foreach($keywords as $keyword){
            $query['body']['query']['bool']['should'][] = ['term' => ['clean_handle' => $keyword]];
        }


        if($minScore){
            $query['body']['min_score'] = $minScore;
        }

        $result = $this->client->search($query);
        if(!empty($result['hits']['hits'])) {
            foreach ($result['hits']['hits'] as $item) {
                return $item['_source'];
            }
        }

        return null;
    }

    private function getTags($keywords, $limit = null, $minScore = null)
    {
        if(!$keywords)
            return [];
        $query = [
            'index' => $this->tagIndex,
            'body'  => [
                'query' => [
                    'bool' => [
                        'should' => []
                    ]
                    /*'match' => [
                        'old_url' => [
                            'query' => $url
                        ],
                    ],*/
                ]
            ],
        ];

        foreach($keywords as $keyword){
            $query['body']['query']['bool']['should'][] = ['term' => ['old_url' => $keyword]];
        }

        if($limit){
            $query['body']['size'] = $limit;
        }

        $result = $this->client->search($query);
        $tags = [];
        if(!empty($result['hits']['hits'])) {
            foreach ($result['hits']['hits'] as $item) {
                $tags[] = $item['_source'];
            }
        }

        return $tags;
    }
}