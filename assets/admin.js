(function($){
'use strict';

var F=[],FAM={},UP={};
var WM={thin:'100',hairline:'100',extralight:'200','extra-light':'200',ultralight:'200','ultra-light':'200',xlight:'200','x-light':'200',light:'300',regular:'400',normal:'400',book:'400',roman:'400',medium:'500',semibold:'600','semi-bold':'600',demibold:'600','demi-bold':'600',bold:'700',extrabold:'800','extra-bold':'800',ultrabold:'800','ultra-bold':'800',xbold:'800','x-bold':'800',ultra:'800',black:'900',heavy:'900',xblack:'900','x-black':'900'};
var WL={'100':'Thin (100)','200':'Extra Light (200)','300':'Light (300)','400':'Regular (400)','500':'Medium (500)','600':'Semi Bold (600)','700':'Bold (700)','800':'Extra Bold (800)','900':'Black (900)'};

function h(s){var d=document.createElement('div');d.textContent=s;return d.innerHTML;}
function a(s){return String(s).replace(/&/g,'&amp;').replace(/"/g,'&quot;');}
function sz(b){return b<1024?b+' B':b<1048576?(b/1024).toFixed(1)+' KB':(b/1048576).toFixed(1)+' MB';}

function parse(fn){
    var ext=fn.split('.').pop().toLowerCase();
    var name=fn.replace(/\.[^.]+$/,'');
    var n=name.replace(/[_\.]/g,'-');
    var it=false;
    if(/[-]?(italic|oblique|it)\b/i.test(n)){it=true;n=n.replace(/[-]?(italic|oblique|it)[-]?/gi,'-');}
    var w='400',fd=false;
    var nm=n.match(/\b(100|200|300|400|500|600|700|800|900)\b/);
    if(nm){w=nm[1];fd=true;n=n.replace(nm[0],'');}
    if(!fd){var ks=Object.keys(WM).sort(function(ab,bb){return bb.length-ab.length;});for(var i=0;i<ks.length;i++){var re=new RegExp('[-]?'+ks[i].replace(/-/g,'[-]?')+'[-]?','i');if(re.test(n)){w=WM[ks[i]];n=n.replace(re,'-');break;}}}
    var fam=n.replace(/[-]+/g,'-').replace(/^[-]+|[-]+$/g,'').replace(/\b(web|webfont|subset|latin|cyrillic)\b/gi,'').replace(/[-]+/g,'-').replace(/^[-]+|[-]+$/g,'').replace(/-/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();}).trim();
    if(!fam)fam=name.replace(/[-_]/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase();}).trim();
    return{family:fam,weight:w,style:it?'italic':'normal',format:ext};
}

function renderMapInto($container, families){
    $container.empty();
    var fns=Object.keys(families).sort();
    for(var fi=0;fi<fns.length;fi++){
        var fn=fns[fi],vs=families[fn],vks=Object.keys(vs).sort();
        var s='<div class="bbfu-fg" data-f="'+a(fn)+'"><div class="bbfu-fh"><input type="text" class="bbfu-fam-name" value="'+a(fn)+'" data-o="'+a(fn)+'"> <span class="bbfu-fb">'+vks.length+'</span></div>';
        for(var vi=0;vi<vks.length;vi++){
            var v=vs[vks[vi]],ft='';
            var fmts=Object.keys(v.formats);
            for(var fi2=0;fi2<fmts.length;fi2++) ft+='<span class="bbfu-ft '+fmts[fi2]+'" title="'+a(v.formats[fmts[fi2]].fn)+'">'+fmts[fi2]+'</span>';
            var wo='';var wk=Object.keys(WL);
            for(var wi=0;wi<wk.length;wi++) wo+='<option value="'+wk[wi]+'" '+(wk[wi]===v.weight?'selected':'')+'>'+WL[wk[wi]]+'</option>';
            s+='<div class="bbfu-vr" data-v="'+a(vks[vi])+'"><select class="bw" data-v="'+a(vks[vi])+'">'+wo+'</select><select class="bs" data-v="'+a(vks[vi])+'"><option value="normal" '+(v.style==='normal'?'selected':'')+'>Normal</option><option value="italic" '+(v.style==='italic'?'selected':'')+'>Italic</option></select><div>'+ft+'</div><button class="bbfu-vd" data-v="'+a(vks[vi])+'">✕</button></div>';
        }
        s+='</div>';$container.append(s);
    }
    $container.off('.b')
    .on('change.b','.bw',function(){var f=$(this).closest('.bbfu-fg').data('f'),v=$(this).data('v');if(families[f]&&families[f][v])families[f][v].weight=$(this).val();})
    .on('change.b','.bs',function(){var f=$(this).closest('.bbfu-fg').data('f'),v=$(this).data('v');if(families[f]&&families[f][v])families[f][v].style=$(this).val();})
    .on('change.b','.bbfu-fam-name',function(){
        var $inp=$(this),oldName=$inp.data('o'),newName=$.trim($inp.val());
        if(!newName||newName===oldName)return;
        if(families[newName]){
            // MERGE into existing family
            var src=families[oldName];
            Object.keys(src).forEach(function(vk){
                if(families[newName][vk]){Object.keys(src[vk].formats).forEach(function(fmt){families[newName][vk].formats[fmt]=src[vk].formats[fmt];});}
                else{families[newName][vk]=src[vk];}
            });
            delete families[oldName];
            renderMapInto($container,families); // re-render to show merged
        } else {
            families[newName]=families[oldName];delete families[oldName];
            $inp.closest('.bbfu-fg').data('f',newName);$inp.data('o',newName);
        }
    })
    .on('click.b','.bbfu-vd',function(){var f=$(this).closest('.bbfu-fg').data('f'),v=$(this).data('v');if(families[f]){delete families[f][v];$(this).closest('.bbfu-vr').remove();if(!Object.keys(families[f]).length){delete families[f];$(this).closest('.bbfu-fg').remove();}}});
}

function step(s){$('#bbfu-drop').toggle(s==='drop'||s==='files');$('#bbfu-sec-files').toggle(s==='files');$('#bbfu-sec-map').toggle(s==='map');$('#bbfu-sec-prog').toggle(s==='prog');$('#bbfu-sec-done').toggle(s==='done');}

function renderFiles(){
    var $c=$('#bbfu-flist');$c.empty();
    if(!F.length){$('#bbfu-sec-files').hide();$('#bbfu-drop').show();return;}
    $('#bbfu-sec-files').show();$('#bbfu-cnt').text(F.length);
    for(var i=0;i<F.length;i++){$c.append('<div class="bbfu-fi"><span class="dashicons dashicons-media-default" style="font-size:14px;width:14px;height:14px;color:#646970"></span><span class="n">'+h(F[i].name)+'</span><span class="s">'+sz(F[i].size)+'</span><button class="x" data-i="'+i+'"><span class="dashicons dashicons-no-alt" style="font-size:14px;width:14px;height:14px"></span></button></div>');}
    $c.find('.x').on('click',function(){F.splice($(this).data('i'),1);renderFiles();if(!F.length)step('drop');});
}

async function doImport(){
    var fns=Object.keys(FAM);if(!fns.length){alert('No fonts');return;}
    var ups=[];fns.forEach(function(fn){Object.keys(FAM[fn]).forEach(function(vk){var v=FAM[fn][vk];Object.keys(v.formats).forEach(function(fmt){ups.push({fam:fn,vk:vk,fmt:fmt,idx:v.formats[fmt].idx,fn:v.formats[fmt].fn});});});});
    step('prog');var $pf=$('#bbfu-pf'),$pt=$('#bbfu-pt'),$log=$('#bbfu-log');$log.empty();$pf.css('width','0%');UP={};var tot=ups.length,done=0;
    for(var i=0;i<ups.length;i++){var it=ups[i],file=F[it.idx];$pt.text('Uploading '+it.fn+' ('+(done+1)+'/'+tot+')...');
    try{var fd=new FormData();fd.append('action','bbfu_upload');fd.append('nonce',BBFU.nonce);fd.append('file',file);var r=await $.ajax({url:BBFU.ajax,type:'POST',data:fd,processData:false,contentType:false});
    if(r.success){if(!UP[it.fam])UP[it.fam]={};if(!UP[it.fam][it.vk])UP[it.fam][it.vk]={weight:FAM[it.fam][it.vk].weight,style:FAM[it.fam][it.vk].style,files:{}};UP[it.fam][it.vk].files[it.fmt]={url:r.data.url};$log.append('<div class="s">✓ '+h(it.fn)+'</div>');}
    else{$log.append('<div class="e">✗ '+h(it.fn)+' — '+(r.data||'Error')+'</div>');}}catch(e){$log.append('<div class="e">✗ '+h(it.fn)+' — '+(e.statusText||'Error')+'</div>');}
    done++;$pf.css('width',(done/tot*75)+'%');$log.scrollTop($log[0].scrollHeight);}
    $pt.text('Creating fonts...');$pf.css('width','85%');
    try{var r2=await $.ajax({url:BBFU.ajax,type:'POST',data:{action:'bbfu_create',nonce:BBFU.nonce,fonts:JSON.stringify(UP),cpt:BBFU.cpt}});$pf.css('width','100%');
    if(r2.success){var $rc=$('#bbfu-res');$rc.empty();(r2.data.ok||[]).forEach(function(x){$rc.append('<div class="bbfu-ri">✓ <b>'+h(x.family)+'</b> — '+x.n+' variant(s) '+(x['new']?'(new)':'(updated)')+'</div>');});(r2.data.err||[]).forEach(function(x){$rc.append('<div class="bbfu-ri err">✗ '+h(x)+'</div>');});step('done');}
    else{$log.append('<div class="e">✗ Failed</div>');}}catch(e){$log.append('<div class="e">✗ '+(e.statusText||'Error')+'</div>');}
    $log.scrollTop($log[0].scrollHeight);
}

// SCAN
var SCAN_FAM={};
function scanStep(s){$('#bbfu-scan-start').toggle(s==='start');$('#bbfu-scan-loading').toggle(s==='loading');$('#bbfu-scan-results').toggle(s==='results');$('#bbfu-scan-prog').toggle(s==='prog');$('#bbfu-scan-done').toggle(s==='done');}

async function doScan(){
    var path=$('#bbfu-scan-path').val().trim();scanStep('loading');
    try{var r=await $.ajax({url:BBFU.ajax,type:'POST',data:{action:'bbfu_scan',nonce:BBFU.nonce,path:path}});
    if(!r.success){alert('Scan failed: '+(r.data||'Error'));scanStep('start');return;}
    var files=r.data.files||[];if(!files.length){alert('No font files found.');scanStep('start');return;}
    var $list=$('#bbfu-scan-list');$list.empty();var regCount=0;
    files.forEach(function(f){var st=f.registered?'<span class="reg">✓ Media</span>':'<span class="unreg">✗ Unreg</span>';$list.append('<div class="bbfu-fi"><span class="dashicons dashicons-media-default" style="font-size:14px;width:14px;height:14px;color:#646970"></span><span class="n">'+h(f.filename)+'</span><span class="s">'+sz(f.size)+'</span>'+st+'</div>');if(f.registered)regCount++;});
    $('#bbfu-scan-cnt').text(files.length);$('#bbfu-scan-reg-info').text(regCount+' registered, '+(files.length-regCount)+' unregistered');
    SCAN_FAM={};files.forEach(function(f){var p=parse(f.filename);if(!SCAN_FAM[p.family])SCAN_FAM[p.family]={};var vk=p.weight+'-'+p.style;if(!SCAN_FAM[p.family][vk])SCAN_FAM[p.family][vk]={weight:p.weight,style:p.style,formats:{}};SCAN_FAM[p.family][vk].formats[p.format]={fn:f.filename,filepath:f.filepath,url:f.url,registered:f.registered};});
    console.log('[BBFU] Scan families:',Object.keys(SCAN_FAM));
    renderMapInto($('#bbfu-scan-map'),SCAN_FAM);scanStep('results');
    }catch(e){alert('Error: '+(e.statusText||'Network'));scanStep('start');}
}

async function doRegister(){
    var fns=Object.keys(SCAN_FAM);if(!fns.length){alert('No fonts');return;}
    var sendData={};
    fns.forEach(function(fn){sendData[fn]=[];var variants=SCAN_FAM[fn];Object.keys(variants).forEach(function(vk){var v=variants[vk];var vt={weight:v.weight,style:v.style,files:{}};Object.keys(v.formats).forEach(function(fmt){vt.files[fmt]={filepath:v.formats[fmt].filepath,url:v.formats[fmt].url};});sendData[fn].push(vt);});});
    console.log('[BBFU] Register data:',JSON.stringify(sendData).substring(0,500));
    scanStep('prog');var $pf=$('#bbfu-scan-pf'),$pt=$('#bbfu-scan-pt'),$log=$('#bbfu-scan-log');$log.empty();$pf.css('width','30%');$pt.text('Registering...');
    try{var r=await $.ajax({url:BBFU.ajax,type:'POST',data:{action:'bbfu_register',nonce:BBFU.nonce,fonts:JSON.stringify(sendData),cpt:BBFU.cpt}});
    console.log('[BBFU] Response:',r);$pf.css('width','100%');
    if(r.success){var $rc=$('#bbfu-scan-res');$rc.empty();var rn=r.data.registered||0;
    if(rn>0)$log.append('<div class="s">✓ Registered '+rn+' file(s) in Media Library</div>');
    // Show per-file debug
    if(r.data.debug && Array.isArray(r.data.debug)){r.data.debug.forEach(function(d){
        if(typeof d === 'string'){$log.append('<div class="s">'+h(d)+'</div>');}
        else{$log.append('<div class="s">→ '+h(d.family)+' pid='+d.pid+' variants='+d.variants+'</div>');
        if(d.faces && typeof d.faces==='object'){Object.keys(d.faces).forEach(function(w){var f=d.faces[w];var parts=[];Object.keys(f).forEach(function(fmt){parts.push(fmt+'=#'+f[fmt]);});$log.append('<div class="s">  w='+w+': '+parts.join(' ')+'</div>');});}
        }
    });}
    (r.data.ok||[]).forEach(function(x){$rc.append('<div class="bbfu-ri">✓ <b>'+h(x.family)+'</b> — '+x.n+' variant(s) '+(x['new']?'(created)':'(updated)')+' | saved:'+x.saved_count+'</div>');});
    (r.data.err||[]).forEach(function(x){$rc.append('<div class="bbfu-ri err">✗ '+h(x)+'</div>');});scanStep('done');}
    else{$log.append('<div class="e">✗ Failed: '+(r.data||'Unknown')+'</div>');}}
    catch(e){console.error('[BBFU]',e);$log.append('<div class="e">✗ '+(e.statusText||'Error')+'</div>');}
    $log.scrollTop($log[0].scrollHeight);
}

// INIT
$(function(){
    var $root=$('#bbfu-root');if(!$root.length)return;
    console.log('[BBFU] v'+BBFU.ver+' mode='+BBFU.mode+' cpt='+BBFU.cpt);
    $root.show();
    var $btn=$('#bbfu-btn').detach(),$scanBtn=$('#bbfu-scan-btn').detach();
    var $pta=$('.page-title-action').first();
    if($pta.length){$pta.after($scanBtn);$pta.after($btn);}else{var $hd=$('.wrap h1,.wrap h2').first();if($hd.length){$hd.after($scanBtn);$hd.after($btn);}}
    $btn.css('display','inline-block');$scanBtn.css('display','inline-block');
    var $wrap=$('#wpbody-content .wrap').first();
    if($wrap.length){var $t=$wrap.find('h1,h2').first();if($t.length){var $ln=$t;$t.nextAll('.notice,.updated,.error,.is-dismissible,div[class*="notice"]').each(function(){$ln=$(this);});$ln.after($root);}else{$wrap.prepend($root);}}
    console.log('[BBFU] Panels:',!!$('#bbfu-panel').length,!!$('#bbfu-scan-panel').length);

    $(document).on('click','#bbfu-btn',function(e){e.preventDefault();$('#bbfu-scan-panel').slideUp(200);$('#bbfu-panel').slideToggle(200);$(this).toggleClass('on');$('#bbfu-scan-btn').removeClass('on');});
    $(document).on('click','#bbfu-scan-btn',function(e){e.preventDefault();$('#bbfu-panel').slideUp(200);$('#bbfu-scan-panel').slideToggle(200);$(this).toggleClass('on');$('#bbfu-btn').removeClass('on');});
    $(document).on('click','#bbfu-drop',function(){$('#bbfu-inp').click();});
    $(document).on('dragover dragenter','#bbfu-drop',function(e){e.preventDefault();e.stopPropagation();$(this).addClass('on');});
    $(document).on('dragleave','#bbfu-drop',function(e){e.preventDefault();e.stopPropagation();$(this).removeClass('on');});
    $(document).on('drop','#bbfu-drop',function(e){e.preventDefault();e.stopPropagation();$(this).removeClass('on');addFiles(e.originalEvent.dataTransfer.files);});
    $(document).on('change','#bbfu-inp',function(){addFiles(this.files);this.value='';});
    $(document).on('click','#bbfu-clr',function(){F=[];renderFiles();step('drop');});
    $(document).on('click','#bbfu-map-btn',function(){FAM={};for(var i=0;i<F.length;i++){var p=parse(F[i].name);p.idx=i;if(!FAM[p.family])FAM[p.family]={};var vk=p.weight+'-'+p.style;if(!FAM[p.family][vk])FAM[p.family][vk]={weight:p.weight,style:p.style,formats:{}};FAM[p.family][vk].formats[p.format]={idx:i,fn:F[i].name};}renderMapInto($('#bbfu-map'),FAM);step('map');});
    $(document).on('click','#bbfu-bk',function(){step('files');});
    $(document).on('click','#bbfu-go',function(){doImport();});
    $(document).on('click','#bbfu-more',function(){F=[];FAM={};UP={};renderFiles();step('drop');});
    function addFiles(fl){var ok=BBFU.exts,added=0;for(var i=0;i<fl.length;i++){var f=fl[i],ext=f.name.split('.').pop().toLowerCase();if(ok.indexOf(ext)===-1)continue;var dup=false;for(var j=0;j<F.length;j++){if(F[j].name===f.name&&F[j].size===f.size){dup=true;break;}}if(!dup){F.push(f);added++;}}if(added){renderFiles();step('files');}}
    $(document).on('click','#bbfu-scan-go',function(){doScan();});
    $(document).on('click','#bbfu-scan-back',function(){scanStep('start');});
    $(document).on('click','#bbfu-register-go',function(){doRegister();});
    $(document).on('click','#bbfu-test-att',async function(){
        var $out=$('#bbfu-debug-output');$out.show().html('<p>Testing attachment creation for Gotham-Thin.woff2...</p>');
        try{
            var r=await $.ajax({url:BBFU.ajax,type:'POST',data:{action:'bbfu_test_attachment',nonce:BBFU.nonce,file:'2025/09/Gotham-Thin.woff2'}});
            console.log('[BBFU] Test result:',r);
            var html='<div class="bbfu-log" style="max-height:400px">';
            if(r.success){
                var d=r.data;
                html+='<div class="s">File: '+d.filepath+'</div>';
                html+='<div class="s">Exists: '+d.exists+'</div>';
                html+='<div class="s">MIME: '+d.mime+'</div>';
                html+='<div class="s">URL: '+d.url+'</div>';
                html+='<div class="s">---</div>';
                html+='<div class="s">wp_insert_attachment result: '+JSON.stringify(d.wp_insert_result)+'</div>';
                html+='<div class="s">wp_get_attachment_url: '+(d.wp_get_attachment_url||'EMPTY')+'</div>';
                html+='<div class="s">---</div>';
                html+='<div class="s">DB insert result: '+JSON.stringify(d.db_insert_result)+'</div>';
                html+='<div class="s">DB wp_get_url: '+(d.db_wp_get_url||'EMPTY')+'</div>';
                html+='<div class="s">DB manual URL: '+(d.db_manual_url||'EMPTY')+'</div>';
                html+='<div class="s">---</div>';
                html+='<div class="s">Existing attachments for this filename:</div>';
                if(d.existing_attachments){
                    d.existing_attachments.forEach(function(a){
                        html+='<div class="s">  ID='+a.ID+' mime='+a.post_mime_type+' guid='+a.guid+' file='+(a.attached_file||'NULL')+'</div>';
                    });
                }
            } else {
                html+='<div class="e">Error: '+JSON.stringify(r.data)+'</div>';
            }
            html+='</div>';$out.html(html);
        }catch(e){$out.html('<div class="bbfu-ri err">Error: '+(e.statusText||'Network')+'</div>');}
    });
    $(document).on('click','#bbfu-debug-meta',async function(){
        var pid=BBFU.post_id;
        if(!pid){
            // Try to get from URL
            var m=window.location.search.match(/post=(\d+)/);
            if(m) pid=m[1];
        }
        if(!pid){alert('No post ID found');return;}
        var $out=$('#bbfu-debug-output');$out.show().html('<p>Loading meta for post #'+pid+'...</p>');
        try{
            var r=await $.ajax({url:BBFU.ajax,type:'POST',data:{action:'bbfu_debug_meta',nonce:BBFU.nonce,post_id:pid}});
            console.log('[BBFU] Debug meta:',r);
            if(r.success){
                var d=r.data;
                var html='<div class="bbfu-log" style="max-height:300px">';
                html+='<div class="s">Post #'+d.post_id+' "'+h(d.post_title)+'" ('+d.post_type+')</div>';
                html+='<div class="s">Meta keys: '+d.meta_keys.join(', ')+'</div>';
                html+='<div class="s">---</div>';
                if(d.variants && Array.isArray(d.variants)){
                    html+='<div class="s">bricks_custom_font_variants: '+d.variants.length+' variants</div>';
                    d.variants.forEach(function(v,i){
                        var urls=[];
                        ['woff2','woff','ttf','otf','eot'].forEach(function(f){if(v[f])urls.push(f+'="'+v[f]+'"');});
                        html+='<div class="s">['+i+'] w='+v['font-weight']+' s='+v['font-style']+' '+(urls.length?urls.join(' '):'NO URLS')+'</div>';
                    });
                } else {
                    html+='<div class="e">bricks_custom_font_variants: '+(d.variants===false?'FALSE':JSON.stringify(d.variants))+'</div>';
                }
                if(d.font_meta){
                    Object.keys(d.font_meta).forEach(function(k){
                        if(k!=='bricks_custom_font_variants'){
                            html+='<div class="s">'+h(k)+': '+JSON.stringify(d.font_meta[k]).substring(0,200)+'</div>';
                        }
                    });
                }
                html+='</div>';
                $out.html(html);
            } else {
                $out.html('<div class="bbfu-ri err">Error: '+(r.data||'Unknown')+'</div>');
            }
        }catch(e){$out.html('<div class="bbfu-ri err">Error: '+(e.statusText||'Network')+'</div>');}
    });
    // After page loads, fix Bricks font_url fields that are empty but have font_id
    if(BBFU.mode==='edit' && BBFU.post_id){
        setTimeout(function(){
            var emptyFields=[];
            $('.bricks-font-variant .font-face').each(function(){
                var $url=$(this).find('input[name="font_url"]');
                var $id=$(this).find('input[name="font_id"]');
                if($url.length && $id.length && !$url.val() && $id.val()){
                    emptyFields.push({$url:$url,$id:$id,attId:$id.val(),$face:$(this)});
                }
            });
            if(!emptyFields.length){console.log('[BBFU] No empty font_url fields');return;}
            console.log('[BBFU] Fixing '+emptyFields.length+' empty font_url fields...');
            // Collect all IDs and fetch in one call
            var ids=emptyFields.map(function(f){return f.attId;});
            $.post(BBFU.ajax,{action:'bbfu_get_attachment_urls',nonce:BBFU.nonce,ids:ids.join(',')},function(r){
                if(!r.success)return;
                var urls=r.data.urls||{};
                emptyFields.forEach(function(f){
                    var url=urls[f.attId];
                    if(url){
                        f.$url.val(url);
                        f.$face.find('.upload').addClass('hide');
                        f.$face.find('.remove').removeClass('hide');
                        console.log('[BBFU] Fixed att#'+f.attId+': '+url);
                    }
                });
            });
        }, 300);
    }

    console.log('[BBFU] Ready ✓');
});
})(jQuery);
