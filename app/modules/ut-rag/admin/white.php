<?php
namespace Controller\Ut_rag\Admin;
use usualtool\Lib\Inc;
use usualtool\Lib\Route;
use Model\Ut_rag\Whitelist as WhitelistModel;
class White{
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
        $back=Route::Link("ut-rag","white.php");
        if($do==="add"){
            $ip=trim((string)($_POST["ip"] ?? ""));
            $note=trim((string)($_POST["note"] ?? ""));
            if(WhitelistModel::Add($ip,$note)){
                Inc::GoUrl($back,"IP 已加入白名单");
            }else{
                Inc::GoUrl($back,"IP 为空或已存在");
            }
        }
        if($do==="remove"){
            $ip=trim((string)($_GET["ip"] ?? $_POST["ip"] ?? ""));
            if($ip!==""){
                WhitelistModel::Remove($ip);
            }
            Inc::GoUrl($back,"IP 已移除");
        }
        $items=WhitelistModel::All();
        $mode=count($items)>0 ? "restricted" : "open";
        $this->app->Runin(array("title","mode","items"),array("访问白名单",$mode,$items));
        $this->app->Open("white.cms");
    }
}
