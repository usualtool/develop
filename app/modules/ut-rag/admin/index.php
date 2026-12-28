<?php
namespace Controller\Ut_rag\Admin;
use usualtool\Lib\Inc;
use usualtool\Lib\Route;
use Model\Ut_rag\Config as ConfigModel;
class Index{
    private $app;
    public function __construct(){
        global $app;
        $this->app=$app;
    }
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        $do=$_GET["do"] ?? "";
        if($do==="save"){
            if((new ConfigModel())->Save($_POST)){
                Inc::GoUrl(Route::Link("ut-rag"),"配置保存成功");
            }else{
                Inc::GoUrl("-1","配置保存失败");
            }
        }
        $config=(new ConfigModel())->Get();
        $this->app->Runin(array("title","config"),array("知识库配置",$config));
        $this->app->Open("index.cms");
    }
}