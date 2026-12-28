<?php
namespace Controller\Ut_rag\Front;
use usualtool\Lib\Route;
use Model\Ut_rag\Config as ConfigModel;
use Model\Ut_rag\Kb as KbModel;
class Index{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        global $app;
        $kb=new KbModel();
        $app->Runin("webplace","知识库问答");
        $app->Runin("ready",$kb->Chunkable());
        $app->Runin("askurl",Route::Link("ut-rag","ask","","front"));
        $app->Runin("myurl",Route::Link("ut-rag","my","","front"));
        $app->Runin("detailurl",Route::Link("ut-rag","detail","","front"));
        $app->Open('index.cms');
    }
}