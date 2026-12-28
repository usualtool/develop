<?php
namespace Controller\Ut_rag\Admin;
use usualtool\Lib\Inc;
use usualtool\Lib\Route;
use Model\Ut_rag\Config as ConfigModel;
use Model\Ut_rag\Kb as KbModel;
class Doc{
    private $app;
    private $dir;
    public function __construct(){
        global $app;
        $this->app=$app;
        $this->dir=(defined("UTF_ROOT") ? UTF_ROOT : "")."/app/modules/ut-rag/docs/";
        if(!is_dir($this->dir)){
            @mkdir($this->dir,0755,true);
        }
        $dbdir=(defined("UTF_ROOT") ? UTF_ROOT : "")."/app/modules/ut-rag/db/";
        if(!is_dir($dbdir)){
            @mkdir($dbdir,0755,true);
        }
    }
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        $do=$_GET["do"] ?? "";
        $kb=new KbModel();
        if($do==="upload"){
            $this->upload($kb);
        }
        if($do==="del"){
            $this->del($kb);
        }
        $config=(new ConfigModel())->Get();
        $vecerr="";
        try{
            $sources=$kb->Sources();
        }catch(\Throwable $e){
            $sources=array();
            $vecerr="向量库不可用：".$e->getMessage();
        }
        $this->app->Runin(array("title","sources","config","updir","vecerr"),array("文档管理",$sources,$config,$this->dir,$vecerr));
        $this->app->Open("doc.cms");
    }
    private function upload(KbModel $kb){
        if(empty($_FILES["docfile"]) || $_FILES["docfile"]["error"]!==UPLOAD_ERR_OK){
            Inc::GoUrl("-1","文件上传失败");
        }
        $name=$_FILES["docfile"]["name"];
        $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        if(!in_array($ext,array("md","txt","docx","pdf"))){
            Inc::GoUrl("-1","仅支持 md/txt/docx/pdf");
        }
        $target=$this->dir.$name;
        if(!move_uploaded_file($_FILES["docfile"]["tmp_name"],$target)){
            Inc::GoUrl("-1","文件保存失败");
        }
        try{
            $count=$kb->Ingest($target);
        }catch(\Throwable $e){
            @unlink($target);
            Inc::GoUrl("-1","入库失败：".$e->getMessage());
        }
        Inc::GoUrl(Route::Link("ut-rag","doc"),"入库成功，共 ".$count." 块");
    }
    private function del(KbModel $kb){
        $source=basename(trim((string)($_GET["source"] ?? "")));
        if($source===""){
            Inc::GoUrl("-1","参数错误");
        }
        $kb->DeleteSource($source);
        $file=$this->dir.$source;
        if(is_file($file)){
            @unlink($file);
        }
        Inc::GoUrl(Route::Link("ut-rag","doc"),"删除成功");
    }
}