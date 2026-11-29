function setcookie(name,value,days){
    var d=new Date();
    d.setTime(d.getTime()+(days||30)*24*60*60*1000);
    document.cookie=name+"="+encodeURIComponent(value)+";expires="+d.toUTCString()+";path=/;SameSite=Lax";
}
function getcookie(name){
    var m=document.cookie.match(new RegExp("(^| )"+name+"=([^;]*)"));
    return m?decodeURIComponent(m[2]):null;
}
function clicklang(lang){
    if(lang==="big5"){
        setcookie("lang","zh");
        setcookie("speak","big5");
    }else{
        setcookie("lang",lang);
        setcookie("speak","");
    }
    location.reload();
}
function checkform(){
    return confirm("该操作具有一定风险,是否继续?");
}
function upload(fileid,inputid,folder,posturl){
    var fileobj=document.getElementById(fileid);
    if(!fileobj||!fileobj.files||!fileobj.files.length){
        alert("上传失败:请先选择文件!");
        return false;
    }
    var form=new FormData();
    form.append("file",fileobj.files[0]);
    form.append("l",folder||"");
    fetch(posturl,{method:"POST",body:form}).then(function(r){return r.text();}).then(function(text){
        var data;
        try{data=JSON.parse(text);}catch(e){data=null;}
        if(data&&data.error==0){
            var target=document.getElementById(inputid);
            if(target){
                target.value=data.pic;
                if(target.type==="hidden"){alert("上传成功!");}
            }
        }else{
            var msg=(data&&data.error)?String(data.error):text;
            alert("上传失败:"+msg.split("|-|")[0].replace(/<br\s*\/?>/gi,"\n"));
        }
    }).catch(function(e){alert("上传失败:"+(e.message||"网络错误"));});
}
function uploads(number,folder,posturl,inputtype,inputfield){
    var max=parseInt(number)||1;
    var type=inputtype||"radio";
    var field=inputfield||"indexpic";
    var list=document.querySelector(".upload_list");
    if(!list){alert("缺少上传列表容器!");return false;}
    var picker=document.createElement("input");
    picker.type="file";
    picker.multiple=true;
    picker.accept="image/jpeg,image/png,image/gif";
    picker.className="d-none";
    picker.addEventListener("change",function(){
        var files=Array.prototype.slice.call(picker.files);
        if(list.children.length+files.length>max){
            alert("最多可上传"+max+"张图片!");
            return;
        }
        files.forEach(function(file){
            var li=document.createElement("li");
            li.className="list-group-item d-flex align-items-center gap-2 mb-1";
            li.innerHTML='<span class="flex-grow-1 small text-truncate">'+file.name+'</span><span class="badge text-bg-info">0%</span>';
            list.appendChild(li);
            var badge=li.querySelector(".badge");
            var form=new FormData();
            form.append("file",file);
            form.append("l",folder||"");
            fetch(posturl,{method:"POST",body:form}).then(function(r){return r.text();}).then(function(text){
                var data;
                try{data=JSON.parse(text);}catch(e){data=null;}
                if(!data||data.error!=0){
                    badge.className="badge text-bg-danger";
                    badge.textContent="失败";
                    return;
                }
                var name=type==="checkbox"?field+"[]":field;
                li.innerHTML="<img src='"+data.pic+"' alt='' appurl='"+posturl+"' class='rounded' width='60' height='60'><label class='mb-0 ms-2 form-check'><input class='form-check-input' type='"+type+"' name='"+name+"' value='"+data.pic+"' checked></label><button type='button' class='btn btn-sm btn-outline-danger ms-auto' onclick='delimg(this)'><i class='fas fa-times'></i></button>";
            }).catch(function(){
                badge.className="badge text-bg-danger";
                badge.textContent="失败";
            });
        });
        picker.value="";
    });
    document.body.appendChild(picker);
    picker.click();
}
function delimg(o,u){
    var node=o.parentNode;
    var img=node.querySelector("img");
    var src=img?img.getAttribute("src"):"";
    var url=u?u:(img?img.getAttribute("appurl")||"":"");
    if(!url){alert("URL为空!");return;}
    var form=new FormData();
    form.append("do","del");
    form.append("img",src);
    fetch(url,{method:"POST",body:form}).then(function(r){return r.json();}).then(function(data){
        if(data.error==0){node.parentNode.removeChild(node);alert("文件删除成功!");}
        else{alert(data.msg||"文件删除失败!");}
    }).catch(function(){alert("网络请求失败，请重试");});
}
document.addEventListener("click",function(e){
    var link=e.target.closest(".ut-item-link");
    if(!link){return;}
    e.preventDefault();
    var menu=link.parentNode;
    document.querySelectorAll(".ut-item-menu.show").forEach(function(m){
        if(m!==menu){m.classList.remove("show");}
    });
    menu.classList.toggle("show");
});
(function(){
    var header=document.querySelector("header.sticky-top");
    if(!header){return;}
    function apply(){
        document.documentElement.style.setProperty("--ut-header-h",header.offsetHeight+"px");
    }
    apply();
    window.addEventListener("resize",apply);
})();
(function(){
    var input=document.querySelector(".type-ahead__input");
    var box=document.querySelector(".type-ahead__suggestions");
    if(!input||!box){return;}
    var base=(window.UT_APPURL||"").replace(/\/$/,"")+(window.UT_DEVELOP||"").replace(/\/$/,"");
    document.addEventListener("click",function(e){
        if(e.target!==input&&!box.contains(e.target)){box.classList.add("d-none");}
    });
    var timer;
    input.addEventListener("keyup",function(){
        var text=input.value.trim();
        clearTimeout(timer);
        if(!text){box.classList.add("d-none");return;}
        timer=setTimeout(function(){
            $.ajax({
                url:base+"/?p=search",
                type:"post",
                data:{key:text},
                dataType:"json",
                success:function(data){
                    if(!data||!data.length){box.innerHTML='<li class="px-2 small text-muted">无匹配模块</li>';box.classList.remove("d-none");return;}
                    var html="";
                    for(var i=0;i<data.length;i++){
                        html+='<li class="px-2 py-1"><a class="text-decoration-none" href="'+base+'/?m='+encodeURIComponent(data[i].mid)+'&p='+encodeURIComponent(data[i].modurl)+'">'+data[i].modname+' : '+data[i].mid+'</a></li>';
                    }
                    box.innerHTML=html;
                    box.classList.remove("d-none");
                },
                error:function(){box.innerHTML='<li class="px-2 small text-muted">搜索失败</li>';box.classList.remove("d-none");}
            });
        },200);
    });
})();
function aiChat(url){
    var box=$("#aiSend");
    if(box.data("aiInit")===1){
        if($("#aiInput").val().trim()!==""){aiChatSend();}
        return;
    }
    box.data("aiInit",1);
    var aiHistory=[];
    var busyRow=null;
    function aiEsc(s){return $("<div>").text(s).html();}
    function aiAdd(role,text,raw){
        var mine=role==="user";
        var row=$("<div>").addClass("d-flex mb-2 "+(mine?"justify-content-end":"justify-content-start"));
        var bubble=$("<div>")
            .addClass((mine?"bg-primary text-white":"bg-light text-body")+" rounded-3 px-3 py-2 small ai-bubble");
        if(raw){bubble.html(text);}else{bubble.html(aiEsc(text).replace(/\n/g,"<br>"));}
        row.append(bubble);
        $("#aiMsgs").append(row);
        $("#aiMsgs").scrollTop($("#aiMsgs")[0].scrollHeight);
        return bubble;
    }
    function aiBusy(show){
        $("#aiSend").prop("disabled",show).toggleClass("disabled",show);
        if(show){
            busyRow=aiAdd("assistant",'<span class="text-muted">思考中...</span>',true).parent();
        }else if(busyRow){
            busyRow.remove();
            busyRow=null;
        }
    }
    function aiChatSend(){
        var v=$("#aiInput").val().trim();
        if(v===""||$("#aiSend").prop("disabled")){return;}
        $("#aiInput").val("");
        aiAdd("user",v);
        aiHistory.push({role:"user",content:v});
        aiBusy(true);
        var body=new URLSearchParams({
            message:v,
            history:JSON.stringify(aiHistory.slice(-10)),
            stream:"1"
        });
        fetch(url,{
            method:"POST",
            headers:{"Content-Type":"application/x-www-form-urlencoded"},
            body:body.toString()
        }).then(function(res){
            if(!res.ok||!res.body){throw new Error("HTTP "+res.status);}
            var reader=res.body.getReader();
            var decoder=new TextDecoder("utf-8");
            var bubble=null;
            var full="";
            var buffer="";
            function feed(text){
                if(bubble===null){
                    aiBusy(false);
                    bubble=aiAdd("assistant","");
                    full="";
                }
                full+=text;
                bubble.html(aiEsc(full).replace(/\n/g,"<br>"));
                $("#aiMsgs").scrollTop($("#aiMsgs")[0].scrollHeight);
            }
            function pump(){
                return reader.read().then(function(r){
                    if(r.done){
                        if(bubble===null){
                            aiBusy(false);
                            aiAdd("assistant","（空回复）");
                        }else if(full===""){
                            bubble.html('<span class="text-muted">（空回复）</span>');
                        }else{
                            aiHistory.push({role:"assistant",content:full});
                        }
                        return;
                    }
                    buffer+=decoder.decode(r.value,{stream:true});
                    var lines=buffer.split("\n");
                    buffer=lines.pop();
                    lines.forEach(function(line){
                        line=line.trim();
                        if(line.indexOf("data:")!==0){return;}
                        var jsonStr=line.slice(5).trim();
                        if(jsonStr==="[DONE]"){return;}
                        try{
                            var data=JSON.parse(jsonStr);
                            if(data.error){
                                var msg=typeof data.error==="object"?(data.error.message||JSON.stringify(data.error)):data.error;
                                feed("出错了："+msg);
                            }else if(data.choices&&data.choices[0]&&data.choices[0].delta&&data.choices[0].delta.content){
                                feed(data.choices[0].delta.content);
                            }
                        }catch(e){}
                    });
                    return pump();
                });
            }
            return pump();
        }).catch(function(){
            aiBusy(false);
            aiAdd("assistant","请求失败，请检查网络或AI配置后重试");
        });
    }
    $("#aiInput").on("keydown",function(e){
        if(e.key==="Enter"){e.preventDefault();aiChatSend();}
    });
    $("#aiClear").on("click",function(){
        aiHistory=[];
        busyRow=null;
        $("#aiMsgs").children().not("#aiGreet").remove();
    });
    if($("#aiInput").val().trim()!==""){aiChatSend();}
}