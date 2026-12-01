<?php
namespace Model\Ut_ai;
class Tool{
    public function Definitions(){
        return \usualtool\Lib\Ai::ToolDefs();
    }
    public function Execute($name,$args){
        return \usualtool\Lib\Ai::ToolExec($name,$args);
    }
}