<?php
namespace Controller\Ut_frame\Admin;
use usualtool\Lib\Ai as UAiLib;
use Model\Ut_ai\Config;
class Chat{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        header('Content-Type: application/json;charset=utf-8');
        if($_SERVER["REQUEST_METHOD"]!=="POST"){
            echo json_encode(array("error"=>"Method Error"));
            return;
        }
        $message=trim((string)($_POST["message"]??""));
        if($message===""){
            echo json_encode(array("error"=>"消息不能为空"));
            return;
        }
        if(mb_strlen($message)>4000){
            $message=mb_substr($message,0,4000);
        }
        $config=new Config();
        $cfg=$config->Get();
        $model=(string)($cfg["index_model"]??"");
        if($model==="" && !empty($cfg["allowed_models"])){
            $model=$cfg["allowed_models"][0];
        }
        if($model===""){
            echo json_encode(array("error"=>"未配置AI模型，请先在「AI 应用-配置」中设置"));
            return;
        }
        $messages=array();
        $systemPrompt=(string)($cfg["system_prompt"]??"");
        if($systemPrompt!==""){
            $messages[]=array("role"=>"system","content"=>$systemPrompt);
        }
        $history=$_POST["history"]??array();
        if(is_string($history)){
            $decoded=json_decode($history,true);
            $history=is_array($decoded)?$decoded:array();
        }
        if(is_array($history)){
            $kept=0;
            foreach($history as $h){
                if($kept>=10){break;}
                $role=(string)($h["role"]??"");
                $content=trim((string)($h["content"]??""));
                if(!in_array($role,array("user","assistant")) || $content===""){
                    continue;
                }
                if(mb_strlen($content)>2000){
                    $content=mb_substr($content,0,2000);
                }
                $messages[]=array("role"=>$role,"content"=>$content);
                $kept++;
            }
        }
        $messages[]=array("role"=>"user","content"=>$message);
        if(($_POST["stream"]??"")==="1"){
            if(!class_exists("usualtool\\Ai\\Ai")){
                echo json_encode(array("error"=>"AI扩展未安装"));
                return;
            }
            $ai=new \usualtool\Ai\Ai();
            echo $ai->Chat($messages,$model,true);
            return;
        }
        $result=UAiLib::Fetch($messages,$model);
        echo json_encode(array(
            "content"=>(string)$result["content"],
            "error"=>(string)$result["error"],
            "model"=>$model
        ),JSON_UNESCAPED_UNICODE);
    }
}