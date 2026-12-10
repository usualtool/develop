/**
 * ut-visual.js 2.0
 */

function ut_set_cookie(name, value, days) {
    var d = new Date();
    d.setTime(d.getTime() + (days || 30) * 24 * 60 * 60 * 1000);
    document.cookie = name + "=" + encodeURIComponent(value) + ";expires=" + d.toUTCString() + ";path=/;SameSite=Lax";
}
function ut_get_cookie(name) {
    var m = document.cookie.match(new RegExp("(^| )" + name + "=([^;]*)"));
    return m ? decodeURIComponent(m[2]) : null;
}
function ut_click_lang(lang) {
    if (lang === "big5") {
        ut_set_cookie("lang", "zh");
        ut_set_cookie("speak", "big5");
    } else {
        ut_set_cookie("lang", lang);
        ut_set_cookie("speak", "");
    }
    location.reload();
}
function ut_check_form() {
    return confirm("该操作具有一定风险,是否继续?");
}
function ut_check_box(form) {
    for (var i = 0; i < form.elements.length; i++) {
        var e = form.elements[i];
        if (e.name !== "checkall" && e.disabled !== true && e.type === "checkbox") {
            e.checked = form.checkall.checked;
        }
    }
}
function ut_change_action(id) {
    var doObj = document.getElementById("do");
    var target = document.getElementById(id);
    if (!doObj || !target) {
        return;
    }
    target.style.display = doObj.value === "move" ? "" : "none";
}
function ut_upload(fileid, inputid, folder, posturl) {
    var fileobj = document.getElementById(fileid);
    if (!fileobj || !fileobj.files || !fileobj.files.length) {
        alert("上传失败:请先选择文件!");
        return false;
    }
    var form = new FormData();
    form.append("file", fileobj.files[0]);
    form.append("l", folder || "");
    fetch(posturl, { method: "POST", body: form }).then(function(r) {
        return r.text();
    }).then(function(text) {
        var data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            data = null;
        }
        if (data && data.error == 0) {
            var target = document.getElementById(inputid);
            if (target) {
                target.value = data.pic;
                if (target.type === "hidden") {
                    alert("上传成功!");
                }
            }
        } else {
            var msg = (data && data.error) ? String(data.error) : text;
            alert("上传失败:" + msg.split("|-|")[0].replace(/<br\s*\/?>/gi, "\n"));
        }
    }).catch(function(e) {
        alert("上传失败:" + (e.message || "网络错误"));
    });
}
function ut_uploads(number, folder, posturl, inputtype, inputfield) {
    var max = parseInt(number) || 1;
    var type = inputtype || "radio";
    var field = inputfield || "indexpic";
    var list = document.querySelector(".upload_list");
    if (!list) {
        alert("缺少上传列表容器!");
        return false;
    }
    var picker = document.createElement("input");
    picker.type = "file";
    picker.multiple = true;
    picker.accept = "image/jpeg,image/png,image/gif";
    picker.className = "d-none";
    picker.addEventListener("change", function() {
        var files = Array.prototype.slice.call(picker.files);
        if (list.children.length + files.length > max) {
            alert("最多可上传" + max + "张图片!");
            return;
        }
        files.forEach(function(file) {
            var li = document.createElement("li");
            li.className = "d-inline-flex align-items-center gap-2 border rounded p-1 me-2 mb-2";
            li.innerHTML = '<span class="small text-truncate">' + file.name + '</span><span class="badge text-bg-info">0%</span>';
            list.appendChild(li);
            var badge = li.querySelector(".badge");
            var form = new FormData();
            form.append("file", file);
            form.append("l", folder || "");
            fetch(posturl, { method: "POST", body: form }).then(function(r) {
                return r.text();
            }).then(function(text) {
                var data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    data = null;
                }
                if (!data || data.error != 0) {
                    badge.className = "badge text-bg-danger";
                    badge.textContent = "失败";
                    return;
                }
                var name = type === "checkbox" ? field + "[]" : field;
                li.innerHTML = "<img src='" + data.pic + "' alt='' appurl='" + posturl + "' class='rounded' width='60' height='60'><div class='form-check mb-0'><input class='form-check-input' type='" + type + "' name='" + name + "' value='" + data.pic + "' checked><label class='form-check-label small'>已选</label></div><button type='button' class='btn btn-sm btn-outline-danger py-0 px-1' onclick='ut_del_img(this)'><i class='fas fa-times'></i></button>";
            }).catch(function() {
                badge.className = "badge text-bg-danger";
                badge.textContent = "失败";
            });
        });
        picker.value = "";
    });
    document.body.appendChild(picker);
    picker.click();
}
function ut_del_item(id) {
    var obj = document.getElementById(id);
    if (obj && obj.parentNode) {
        obj.parentNode.removeChild(obj);
    }
}
function ut_del_img(o, u) {
    var node = o.closest("li") || o.parentNode;
    var img = node.querySelector("img");
    var src = img ? img.getAttribute("src") : "";
    var url = u ? u : (img ? img.getAttribute("appurl") || "" : "");
    if (!url) {
        alert("URL为空!");
        return;
    }
    if (!confirm("确定要删除该图片吗?")) {
        return;
    }
    var form = new FormData();
    form.append("do", "del");
    form.append("img", src);
    fetch(url, { method: "POST", body: form, credentials: "same-origin" }).then(function(r) {
        return r.text();
    }).then(function(text) {
        var data;
        try {
            data = JSON.parse(text);
        } catch (e) {
            alert("删除失败：" + text.replace(/<[^>]*>/g, "").trim().slice(0, 60));
            return;
        }
        if (data.error == 0) {
            alert(data.msg || "删除成功!");
            if (node.parentNode) {
                node.parentNode.removeChild(node);
            }
        } else {
            alert(data.msg || data.error || "文件删除失败!");
        }
    }).catch(function() {
        alert("网络请求失败，请重试");
    });
}
document.addEventListener("click", function(e) {
    var link = e.target.closest(".ut-item-link");
    if (!link) {
        return;
    }
    e.preventDefault();
    var menu = link.parentNode;
    document.querySelectorAll(".ut-item-menu.show").forEach(function(m) {
        if (m !== menu) {
            m.classList.remove("show");
        }
    });
    menu.classList.toggle("show");
});
(function() {
    var header = document.querySelector("header.sticky-top");
    if (!header) {
        return;
    }
    function apply() {
        document.documentElement.style.setProperty("--ut-header-h", header.offsetHeight + "px");
    }
    apply();
    window.addEventListener("resize", apply);
})();
(function() {
    var input = document.querySelector(".type-ahead__input");
    var box = document.querySelector(".type-ahead__suggestions");
    if (!input || !box) {
        return;
    }
    var base = (window.UT_APPURL || "").replace(/\/$/, "") + (window.UT_DEVELOP || "").replace(/\/$/, "");
    document.addEventListener("click", function(e) {
        if (e.target !== input && !box.contains(e.target)) {
            box.classList.add("d-none");
        }
    });
    var timer;
    input.addEventListener("keyup", function() {
        var text = input.value.trim();
        clearTimeout(timer);
        if (!text) {
            box.classList.add("d-none");
            return;
        }
        timer = setTimeout(function() {
            $.ajax({
                url: base + "/?p=search",
                type: "post",
                data: { key: text },
                dataType: "json",
                success: function(data) {
                    if (!data || !data.length) {
                        box.innerHTML = '<li class="px-2 small text-muted">无匹配模块</li>';
                        box.classList.remove("d-none");
                        return;
                    }
                    var html = "";
                    for (var i = 0; i < data.length; i++) {
                        html += '<li class="px-2 py-1"><a class="text-decoration-none" href="' + base + '/?m=' + encodeURIComponent(data[i].mid) + '&p=' + encodeURIComponent(data[i].modurl) + '">' + data[i].modname + ' : ' + data[i].mid + '</a></li>';
                    }
                    box.innerHTML = html;
                    box.classList.remove("d-none");
                },
                error: function() {
                    box.innerHTML = '<li class="px-2 small text-muted">搜索失败</li>';
                    box.classList.remove("d-none");
                }
            });
        }, 200);
    });
})();
function ut_ai_chat(url) {
    var box = $("#ut-aichat-send");
    if (box.data("ut-aichat-init") === 1) {
        if ($("#ut-aichat-input").val().trim() !== "") {
            box.data("ut-aichat-send")();
        }
        return;
    }
    box.data("ut-aichat-init", 1);
    box.data("ut-aichat-send", aichatsend);
    var aiHistory = [];
    var busyRow = null;
    var aiChatCode = "";
    var seedCode = String(box.attr("data-ut-aichat-code") || "");
    if (seedCode !== "") {
        aiChatCode = seedCode;
    }
    var seedHistory = String(box.attr("data-ut-aichat-history") || "");
    if (seedHistory !== "") {
        try {
            var seeded = JSON.parse(seedHistory);
            if (Object.prototype.toString.call(seeded).slice(8, -1) === "Array") {
                aiHistory = seeded;
            }
        } catch (e) {}
    }
    function aichatcode() {
        if (aiChatCode === "") {
            aiChatCode = Date.now().toString(36) + Math.random().toString(36).slice(2, 10);
        }
        return aiChatCode;
    }
function aiesc(s) {
    return $("<div>").text(s).html();
}
function ut_md(s) {
    function inline(t) {
        t = aiesc(t);
        t = t.replace(/`([^`]+)`/g, "<code>$1</code>");
        t = t.replace(/\*\*([^*]+)\*\*/g, "<strong>$1</strong>");
        t = t.replace(/(^|[^*])\*([^*]+)\*/g, "$1<em>$2</em>");
            t = t.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener">$1</a>');
            return t;
        }
        var lines = String(s == null ? "" : s).replace(/\r\n?/g, "\n").split("\n");
        var out = [], code = null, list = null, items = [];
        function closeList() {
            if (list) {
                out.push("<" + list + ">" + items.join("") + "</" + list + ">");
                list = null;
                items = [];
            }
        }
        for (var i = 0; i < lines.length; i++) {
            var line = lines[i], m;
            if (/^\s*```/.test(line)) {
                if (code) {
                    out.push("<pre><code>" + aiesc(code.join("\n")) + "</code></pre>");
                    code = null;
                } else {
                    closeList();
                    code = [];
                }
                continue;
            }
            if (code) { code.push(line); continue; }
            if (/^\s*$/.test(line)) { closeList(); continue; }
            if (/^\s*\|/.test(line)) {
                var rows = [];
                while (i < lines.length && /^\s*\|/.test(lines[i])) { rows.push(lines[i]); i++; }
                i--;
                if (rows.length > 1 && /^\s*\|[\s:|-]+\|\s*$/.test(rows[1])) {
                    closeList();
                    var head = '<table class="table table-sm"><thead><tr>';
                    var cols = rows[0].split("|").slice(1, -1);
                    for (var c = 0; c < cols.length; c++) { head += "<th>" + inline(cols[c].trim()) + "</th>"; }
                    head += "</tr></thead><tbody>";
                    for (var r = 2; r < rows.length; r++) {
                        var cs = rows[r].split("|").slice(1, -1);
                        head += "<tr>";
                        for (var c2 = 0; c2 < cs.length; c2++) { head += "<td>" + inline(cs[c2].trim()) + "</td>"; }
                        head += "</tr>";
                    }
                    out.push('<div class="table-responsive">' + head + "</tbody></table></div>");
                    continue;
                }
                for (var r2 = 0; r2 < rows.length; r2++) { out.push("<p>" + inline(rows[r2]) + "</p>"); }
                continue;
            }
            if ((m = line.match(/^(#{1,6})\s+(.*)$/))) {
                closeList();
                var n = m[1].length;
                out.push("<h" + n + ' class="h6 fw-bold">' + inline(m[2]) + "</h" + n + ">");
                continue;
            }
            if ((m = line.match(/^\s*[-*+]\s+(.*)$/))) {
                if (list !== "ul") { closeList(); list = "ul"; }
                items.push("<li>" + inline(m[1]) + "</li>");
                continue;
            }
            if ((m = line.match(/^\s*\d+\.\s+(.*)$/))) {
                if (list !== "ol") { closeList(); list = "ol"; }
                items.push("<li>" + inline(m[1]) + "</li>");
                continue;
            }
            if (/^\s*>\s?/.test(line)) {
                closeList();
                out.push("<blockquote>" + inline(line.replace(/^\s*>\s?/, "")) + "</blockquote>");
                continue;
            }
            if (/^\s*(---+|\*\*\*+|___+)\s*$/.test(line)) {
                closeList();
                out.push("<hr>");
                continue;
            }
            closeList();
            out.push("<p>" + inline(line) + "</p>");
        }
        closeList();
        if (code) { out.push("<pre><code>" + aiesc(code.join("\n")) + "</code></pre>"); }
        return out.join("");
    }
    function aiadd(role, text, raw) {
        var mine = role === "user";
        var row = $("<div>").addClass("d-flex mb-2 " + (mine ? "justify-content-end" : "justify-content-start"));
        var bubble = $("<div>")
            .addClass((mine ? "bg-primary text-white" : "text-body") + " rounded-3 px-3 py-2 small ut-aichat-bubble");
        if (raw) {
            bubble.html(text);
        } else if (mine) {
            bubble.html(aiesc(text).replace(/\n/g, "<br>"));
        } else {
            bubble.html(ut_md(text));
        }
        row.append(bubble);
        $("#ut-aichat").append(row);
        $("#ut-aichat").scrollTop($("#ut-aichat")[0].scrollHeight);
        return bubble;
    }
    function aibusy(show) {
        $("#ut-aichat-send").prop("disabled", show).toggleClass("disabled", show);
        if (show) {
            busyRow = aiadd("assistant", '<span class="text-muted"><span class="spinner-border spinner-border-sm me-1"></span>思考中...</span>', true).parent();
        } else if (busyRow) {
            busyRow.remove();
            busyRow = null;
        }
    }
    function aichatsend() {
        var v = $("#ut-aichat-input").val().trim();
        if (v === "" || $("#ut-aichat-send").prop("disabled")) {
            return;
        }
        $("#ut-aichat-input").val("");
        aiadd("user", v);
        aiHistory.push({ role: "user", content: v });
        aibusy(true);
        var streamRow = null;
        var streamText = "";
        var body = new URLSearchParams({
            message: v,
            history: JSON.stringify(aiHistory.slice(-10)),
            code: aichatcode()
        });
        function handleEvent(obj) {
            if (obj.event === "content") {
                if (!streamRow) {
                    aibusy(false);
                    streamRow = aiadd("assistant", "", false);
                }
                streamText += obj.text || "";
                streamRow.html(aiesc(streamText).replace(/\n/g, "<br>"));
                $("#ut-aichat").scrollTop($("#ut-aichat")[0].scrollHeight);
            } else if (obj.event === "error") {
                if (streamRow) {
                    streamRow.html('<span class="text-danger">' + aiesc(obj.text || "") + "</span>");
                } else {
                    aibusy(false);
                    aiadd("assistant", "出错了：" + (obj.text || ""));
                }
            } else if (obj.event === "busy" || obj.event === "thinking") {
                if (streamRow) {
                    streamRow.html(aiesc(streamText).replace(/\n/g, "<br>") +
                        '<span class="text-muted ms-1"><span class="spinner-border spinner-border-sm me-1"></span>执行中...</span>');
                } else if (!busyRow) {
                    aibusy(true);
                }
                $("#ut-aichat").scrollTop($("#ut-aichat")[0].scrollHeight);
            } else if (obj.event === "reply") {
                var content = (obj.text || "").trim();
                if (streamRow) {
                    streamRow.html(content !== "" ? ut_md(content) : '<span class="text-muted">（空回复）</span>');
                } else {
                    aibusy(false);
                    aiadd("assistant", content !== "" ? content : "（空回复）");
                }
                if (content !== "") {
                    aiHistory.push({ role: "assistant", content: content });
                }
            } else if (obj.event === "end") {
                aibusy(false);
            }
        }
        fetch(url, {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: body.toString()
        }).then(function(res) {
            if (!res.ok) {
                throw new Error("HTTP " + res.status);
            }
            var reader = res.body.getReader();
            var decoder = new TextDecoder("utf-8");
            var buf = "";
            function processBuf() {
                var parts = buf.split("\n\n");
                buf = parts.pop();
                parts.forEach(function(chunk) {
                    chunk.split("\n").forEach(function(line) {
                        if (line.indexOf("data: ") === 0) {
                            try {
                                handleEvent(JSON.parse(line.slice(6)));
                            } catch (e) {}
                        }
                    });
                });
            }
            function pump() {
                return reader.read().then(function(r) {
                    if (r.done) {
                        buf += decoder.decode();
                        if (buf.trim() !== "") { processBuf(); }
                        return;
                    }
                    buf += decoder.decode(r.value, { stream: true });
                    processBuf();
                    return pump();
                });
            }
            return pump();
        }).catch(function() {
            aibusy(false);
            if (streamRow) {
                streamRow.html('<span class="text-danger">请求失败，请检查网络或AI配置后重试</span>');
            } else {
                aiadd("assistant", "请求失败，请检查网络或AI配置后重试");
            }
        });
    }
    $("#ut-aichat-input").on("keydown", function(e) {
        if (e.key === "Enter") {
            e.preventDefault();
            aichatsend();
        }
    });
    $("#ut-aichat-clear").on("click", function() {
        aiHistory = [];
        busyRow = null;
        aiChatCode = "";
        $("#ut-aichat").children().not("#ut-aichat-greet").remove();
    });
    if ($("#ut-aichat-input").val().trim() !== "") {
        box.data("ut-aichat-send")();
    }
}
// 回车直接发送：未初始化时先走 ut_ai_chat 初始化（输入非空会立即发送），已初始化时由内部回车监听负责
$(function() {
    var input = $("#ut-aichat-input");
    var send = $("#ut-aichat-send");
    if (input.length === 0 || send.length === 0) {
        return;
    }
    input.on("keydown", function(e) {
        if (e.key === "Enter" && !e.shiftKey) {
            e.preventDefault();
            if (send.data("ut-aichat-init") !== 1) {
                ut_ai_chat(send.attr("data-ut-aichat-url") || "");
            }
        }
    });
});