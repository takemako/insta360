(function(){
  var link=document.querySelector('link[rel="stylesheet"]');
  var root=link?link.href.replace(/assets\/css\/style\.css.*$/,''):(location.origin+'/');
  var bar=document.createElement('div');bar.id='cmp-bar';
  bar.innerHTML='<span id="cmp-count"></span><a id="cmp-go" href="#">比較する</a><a href="#" id="cmp-clear">クリア</a>';
  document.body.appendChild(bar);
  function sync(){
    var sel=[].slice.call(document.querySelectorAll('.cmp-check:checked')).map(function(c){return c.value});
    bar.style.display=sel.length?'flex':'none';
    document.getElementById('cmp-count').textContent=sel.length+'点を選択中（最大3点）';
    document.getElementById('cmp-go').href=root+'compare?ids='+encodeURIComponent(sel.slice(0,3).join(','));
  }
  document.addEventListener('change',function(ev){
    if(!ev.target.classList.contains('cmp-check'))return;
    if(document.querySelectorAll('.cmp-check:checked').length>3){ev.target.checked=false;alert('比較は3点までです');}
    sync();
  });
  bar.querySelector('#cmp-clear').addEventListener('click',function(ev){ev.preventDefault();
    document.querySelectorAll('.cmp-check:checked').forEach(function(c){c.checked=false});sync();});
})();
