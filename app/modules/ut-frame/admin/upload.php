<?php
namespace Controller\Ut_frame\Admin;
use usualtool\Lib\Inc;
class Upload{
    public function __call($name,$args){
        $this->index();
    }
    public function index(){
        global $config;
        $do=empty($_GET["do"]) ? ($_POST["do"] ?? "") : $_GET["do"];
        if($do=="del"){
            $img=(str_replace("..","",$_POST['img'] ?? ""));
            $img=parse_url($img,PHP_URL_PATH) ?: $img;
            if(in_array(strtolower(substr($img,-4)),array(
                ".jpg",
                ".jpeg",
                ".png",
                ".gif"))){
                if(strpos($img,"/assets/")!==false){
                    $img=substr($img,strpos($img,"/assets/"));
                }
                $file=$img[0]==="/" ? OPEN_ROOT.$img : OPEN_ROOT."/".$img;
                $ok=Inc::UnlinkFile($file);
                echo json_encode(array(
                    "error"=>$ok?0:1,
                    "msg"=>$ok?"删除成功!":"文件不存在或删除失败!"
                ));
            }else{
                echo json_encode(array(
                    "error"=>1,
                    "msg"=>"文件类型不允许删除!"
                ));
            }
        }else{
            if(!empty($_POST['l'])){
                $l=str_replace("..","",$_POST['l']);
            }else{
                $l="upload";
            }
            $path = OPEN_ROOT."/assets/".$l."/";
            $file = $_FILES['file'] ?? array("name"=>"","tmp_name"=>"");
            $name = $file['name'];
            $type = strtolower(substr($name,strrpos($name,'.')+1));
            $fname=date('Ymd').str_pad(mt_rand(1, 99999),5,'0',STR_PAD_LEFT).".".$type;
            $picurl = $path . $fname;
            $allow_type = array(
                'jpg',
                'jpeg',
                'gif',
                'png',
                'zip',
                'rar',
                'mp4',
                'mp3',
                'm3u8',
                'lrc',
                'ico',
                'doc',
                'docx',
                'xls',
                'xlsx'
            );
            if(!in_array($type, $allow_type)){
                echo json_encode(array(
                    "error"=>"The file format is incorrect!")
                );
            }elseif(!is_uploaded_file($file['tmp_name'])){
                echo json_encode(array(
                    "error"=>"Illegal source of documents!<br>|-|Illegal source of documents!")
                );
            }else{
                $fp=fopen($file['tmp_name'],'rb');
                $head=$fp ? fread($fp,65536) : "";
                if($fp){ fclose($fp); }
                if(stripos($head,"<?php")!==false || stripos($head,"<?=")!==false){
                    echo json_encode(array(
                        "error"=>"The file content is illegal!")
                    );
                }elseif(move_uploaded_file($file['tmp_name'],$picurl)){
                    echo json_encode(array(
                        "error"=>"0",
                        "pic"=>str_replace(OPEN_ROOT,$config["APPURL"],$picurl),
                        "name"=>$fname,
                        "post"=>$config["APPURL"])
                    );
                }else{
                    echo json_encode(array(
                        "error"=>"File upload failed!")
                    );
                }
            }
        }
    }
}