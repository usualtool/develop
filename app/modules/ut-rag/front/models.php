<?php
namespace Controller\Ut_rag\Front;
use Model\Ut_rag\Config as ConfigModel;
class Models{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        header('Content-Type: application/json;charset=utf-8');
        $cfg=(new ConfigModel())->Get();
        $name=$cfg["chat_model"]!=="" ? $cfg["chat_model"] : "know";
        echo json_encode(array(
            "object"=>"list",
            "data"=>array(array(
                "id"=>$name,
                "object"=>"model",
                "created"=>time(),
                "owned_by"=>"usualtool"
            ))
        ),JSON_UNESCAPED_UNICODE);
    }
}
