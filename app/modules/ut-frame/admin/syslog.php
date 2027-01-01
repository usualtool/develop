<?php
namespace Controller\Ut_frame\Admin;
use usualtool\Lib\Inc;
use usualtool\Lib\Route;
use usualtool\Lib\Ai;
class Syslog{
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
        if($do==="ai"){
            $this->ai();
            return;
        }
        /**
         * 错误日志
         */
        $logs=$this->Logs();
        $pagenum=10;
        $querynum=count($logs);
        $totalpage=ceil($querynum/$pagenum);
        $curpage=empty($_GET["page"]) ? 1 : intval($_GET["page"]);
        if($curpage<1){
            $curpage=1;
        }
        if($totalpage>0 && $curpage>$totalpage){
            $curpage=$totalpage;
        }
        $this->app->Runin(array("log_error","total","curpage","listnum","pagelink","querynum","aiurl"),array(array_slice($logs,($curpage-1)*$pagenum,$pagenum),$totalpage,$curpage,$pagenum,"",$querynum,Route::Link("ut-frame","syslog","do=ai","admin")));
        /**
         * 载入模板
         */
        $this->app->Open("syslog.cms");
    }
    /**
     * 单条日志的 AI 解析
     */
    private function ai(){
        header('Content-Type: application/json;charset=utf-8');
        @set_time_limit(60);
        $id=isset($_POST["id"])?intval($_POST["id"]):-1;
        $logs=$this->Logs();
        if(!isset($logs[$id])){
            echo json_encode(array("error"=>"日志已变化，请刷新页面后重试"),JSON_UNESCAPED_UNICODE);
            return;
        }
        $config=Ai::Config();
        $missing=array();
        foreach(array("upstream_base_url","upstream_api_key","index_model") as $key){
            if(trim((string)($config[$key] ?? ""))===""){
                $missing[]=strtoupper($key);
            }
        }
        if(!empty($missing)){
            echo json_encode(array("error"=>"AI 未配置完整，缺少：".implode("、",$missing)),JSON_UNESCAPED_UNICODE);
            return;
        }
        $item=$logs[$id];
        $result=Ai::DiagnoseLog($item["content"]);
        $result["time"]=$item["time"];
        echo json_encode($result,JSON_UNESCAPED_UNICODE);
    }
    /**
     * 读取并倒序排列，附连续编号供前端定位
     */
    private function Logs(){
        $logs=array_reverse($this->Parse(UTF_ROOT."/log/php_errors.log"));
        foreach($logs as $k=>$v){
            $logs[$k]["id"]=$k;
        }
        return $logs;
    }
    /**
     * 解析 PHP 错误日志
     */
    private function Parse($path){
        if(!file_exists($path) || !is_readable($path)){
            return [];
        }
        $parsedLogs = [];
        $pattern = '/^\[(?P<time>\d{2}-\w{3}-\d{4} \d{2}:\d{2}:\d{2})(?:\s+[^\]]+)?\]\s+(?P<content>.*)$/';
        $handle = fopen($path, 'r');
        if($handle){
            while(($line = fgets($handle)) !== false){
                $line = rtrim($line, "\r\n");
                if($line==='') continue;
                if(preg_match($pattern, $line, $matches)){
                    list($fullLine, $timeStr, $contentStr) = $matches;
                    $level="其他";
                    $lvclass="bg-secondary-lt";
                    if(stripos($contentStr,"Fatal error")!==false){
                        $level="Fatal";
                        $lvclass="bg-red-lt";
                    }elseif(stripos($contentStr,"Parse error")!==false){
                        $level="Parse";
                        $lvclass="bg-orange-lt";
                    }elseif(stripos($contentStr,"Warning")!==false){
                        $level="Warning";
                        $lvclass="bg-yellow-lt";
                    }elseif(stripos($contentStr,"Notice")!==false){
                        $level="Notice";
                        $lvclass="bg-azure-lt";
                    }elseif(stripos($contentStr,"Deprecated")!==false){
                        $level="Deprecated";
                        $lvclass="bg-purple-lt";
                    }
                    $parsedLogs[] = [
                        'time'    => $timeStr,
                        'content' => $contentStr,
                        'level'   => $level,
                        'lvclass' => $lvclass
                    ];
                }
            }
            fclose($handle);
        }
        return $parsedLogs;
    }
}