<?php
namespace Controller\Ut_plugin\Admin;
use usualtool\Lib\Inc;
use usualtool\Lib\Data;
class Plugin_view{
    private $app;
    public function __construct(){
        global $app;
        $this->app=$app;
    }
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        $pid=($_GET["pid"] ?? "");
        /**
         * 插件信息
         */
        $this->app->Runin("plugin",Data::QueryData("cms_plugin","","pid=?","","",array($pid))["querydata"]);
        /**
         * 插件后台转化
         */
        $plugin_dir=APP_ROOT."/plugins/".$pid;
        $plugin_file=$plugin_dir."/admin.php";
        $config_file=$plugin_dir."/usualtool.config";
        $code=is_file($config_file) ? Inc::StrSubstr("<code><![CDATA[","]]></code>",file_get_contents($config_file)) : "";
        $cfg=is_file($config_file) ? file_get_contents($config_file) : "";
        $cut=strpos($cfg,"<code>");
        $head=($cut!==false) ? substr($cfg,0,$cut) : $cfg;
        $style="0";
        if(preg_match('/<style>\s*([01])\s*<\/style>/',$head,$m)){
            $style=$m[1];
        }
        $bs5=($style==="1");
        if(!empty($code) && $code!="0"){
            $code=preg_replace(array('/^\s*\?>/','/^\r?\n/'),'',$code);
            $sign=md5($code);
            $text=is_file($plugin_file) ? file_get_contents($plugin_file) : "";
            $marked=preg_match('/\/\*'.$pid.'-md5:([0-9a-f]{32})\*\//',$text,$m) ? $m[1] : "";
            $need=$text==="" || ($marked!=="" && $marked!==$sign);
            if($bs5){
                $need=$need || ($text!=="" && strpos($text,"ut-plugin-content")===false);
            }else{
                $need=$need || ($text!=="" && strpos($text,"ut-plugin-content")!==false);
            }
            if($need){
                if($bs5){
                    @file_put_contents($plugin_file,"<?php /*".$pid."-md5:".$sign."*/?>\r\n<div class=\"ut-plugin-content\">\n".$code."\n</div>");
                }else{
                    @file_put_contents($plugin_file,"<?php /*".$pid."-md5:".$sign."*/?>\r\n".$code);
                }
            }
        }elseif(!is_file($plugin_file)){
            $plugin_file="";
        }
        $this->app->Runin(
            array("pid","plugin_file"),
            array($pid,$plugin_file)
        );
        if($bs5){
            echo '<script>window.addEventListener("DOMContentLoaded",function(){if(!document.querySelector(\'link[href*="bootstrap.ut-scope.min.css"]\')){var l=document.createElement("link");l.rel="stylesheet";l.href="/assets/css/bootstrap.ut-scope.min.css";document.head.appendChild(l);}if(!document.querySelector(\'script[src*="bootstrap.bundle.min.js"]\')&&typeof bootstrap==="undefined"){var s=document.createElement("script");s.src="/assets/js/bootstrap.bundle.min.js";document.head.appendChild(s);}if(typeof jQuery==="undefined"){var j=document.createElement("script");j.src="/assets/js/jquery.min.js";document.head.appendChild(j);}});</script>' . "\n";
        }
        $this->app->Open("plugin_view.cms");
    }
}