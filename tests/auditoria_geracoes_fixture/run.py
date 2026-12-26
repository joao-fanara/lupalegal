from pathlib import Path
import hashlib,json,tempfile,subprocess,os,shlex,socket,time,shutil,http.client
root=Path(__file__).resolve().parents[2]
src=Path(__file__).resolve().parent
def sha(b):return hashlib.sha256(b).hexdigest()
def js(v):return (json.dumps(v,ensure_ascii=False,sort_keys=True,separators=(',',':'))+'\n').encode()
def write(p,b,mode=None):p.parent.mkdir(parents=True,exist_ok=True);p.write_bytes(b);p.chmod(mode) if mode is not None else None
def files(v):
 f={'cobertura.json':js({'chamadas':{},'funcoes_das_telas':{},'v':v}),'regras.json':js([]),'indice.json':js([{'slug':'leia-me','titulo':'Fixture'}]),'desenhos.json':js({'a':'fixture'}),'archify/painel-visao-geral.html':b'<html>fixture</html>','archify/painel-funcoes.html':b'<html>fixture</html>','docs/leia-me.html':f'<p>FIX-{v}</p><a href="/painel/auditoria?doc=cobertura">Link</a><img src="/painel/auditoria/desenho/a.svg">'.encode()}
 for i in range(1,27):f[f'docs/{i:02d}-fixture.html']=b'<p>fixture</p>'
 assert len(f)==33
 pub={k:sha(b.replace(b'\r\n',b'\n')) for k,b in f.items()}
 f['autenticacao.json']=js({'publicados':pub});f['desenhos/a.svg']=b'<svg xmlns="http://www.w3.org/2000/svg"></svg>'
 return f
def make_gen(store,v):
 f=files(v);man=js({'schema':1,'arquivos':{k:{'sha256':sha(b),'bytes':len(b)} for k,b in f.items()}});gid=sha(man)
 path=store/'releases'/gid
 for k,b in f.items():write(path/k,b,0o400)
 write(path/'manifesto.json',man,0o400)
 for p in sorted(path.rglob('*'),key=lambda p:len(p.parts),reverse=True):
  if p.is_dir():p.chmod(0o500)
 path.chmod(0o500);return gid,f
def state(store,n,v):
 p=store/'tmp';write(p,(v+'\n').encode(),0o400);os.replace(p,store/n)
n=0
def ck(ok,msg):
 global n
 assert ok,msg;n+=1;print('ok',msg)
with tempfile.TemporaryDirectory() as t:
 d=Path(t);app=d/'app';app.mkdir();pub=d/'public/painel';pub.mkdir(parents=True)
 shutil.copy(root/'public/painel/index.php',pub/'index.php')
 for name in ['AuditoriaGeracao.php','AuditoriaGeracaoRota.php']:shutil.copy(root/'app'/name,app/name)
 for name in ['bootstrap.php','PainelAcesso.php']:shutil.copy(src/name,app/name)
 # Dependencies deliberately mocked; router and auditoria view are exact patch files, ACL branches real, no database.
 for name in ['Interno','Contratacoes','Empresas','BeneficiosFiscais','Boletim','CaminhosBeneficios','Mapa','PncpPublicacao','Prazos','Emendas','AlerjContratos','AlerjLicitacoes','Sancionados','TomadasContas']:
  (app/(name+'.php')).write_text('<?php '+('final class Empresas {public static function semAcento($s){return $s;}}' if name=='Empresas' else ''))
 v=app/'Views/painel';v.mkdir(parents=True);shutil.copy(root/'app/Views/painel/auditoria.php',v/'auditoria.php')
 (v/'_pecas.php').write_text('<?php');(v/'_layout.php').write_text('<?php echo $conteudo;')
 flat=app/'dados/auditoria';store=app/'dados/auditoria-geracoes';(store/'releases').mkdir(parents=True);store.chmod(0o700);(store/'releases').chmod(0o700)
 for k,b in files('FLAT').items():write(flat/k,b)
 a,fa=make_gen(store,'A');b,fb=make_gen(store,'B');state(store,'state','never')
 sessions=d/'sessions';sessions.mkdir()
 php=shlex.split(os.environ.get('PHP_BIN','php'));args=shlex.split(os.environ.get('PHP_ARGS',''))
 with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
 log=(d/'server.log').open('w')
 proc=subprocess.Popen(php+args+['-d','session.save_path='+str(sessions),'-S',f'127.0.0.1:{port}',str(pub/'index.php')],stdout=log,stderr=log)
 cookie=''
 def req(path,method='GET',auth=True):
  c=http.client.HTTPConnection('127.0.0.1',port,timeout=5);headers={'Cookie':cookie} if auth and cookie else {};c.request(method,path,headers=headers);r=c.getresponse();result=(r.status,{k.lower():v for k,v in r.getheaders()},r.read());c.close();return result
 try:
  for _ in range(50):
   try:req('/painel/auditoria/atual',auth=False);break
   except OSError:time.sleep(.05)
  canon='/painel/auditoria/g/'+a
  x=req(canon,auth=False);ck(x[0]==403 and b'FIX-A' not in x[2] and 'no-store' in x[1]['cache-control'],'router sem sessão 403 antes da resolução')
  x=req('/painel/entrar/'+str('a'*64),auth=False);ck(x[0]==303,'entrada fixture real no router');cookie=x[1]['set-cookie'].split(';')[0]
  ck(req(canon)[0]==404 and req('/painel/auditoria/atual')[0]==404,'flag default false novas URLs')
  ck(b'FIX-FLAT' in req('/painel/auditoria')[2],'legado flat com flag false')
  (d/'enabled').touch();x=req('/painel/auditoria/atual');ck(x[0]==302 and x[1]['location']=='/painel/auditoria' and 'no-store' in x[1]['cache-control'],'never ativado redireciona flat')
  state(store,'state','activated');ck(req('/painel/auditoria/atual')[0]==503,'activated sem pointer falha fechado')
  state(store,'current',a);x=req('/painel/auditoria/atual');ck(x[0]==302 and x[1]['location']==canon,'ponteiro válido redirect canonical')
  x=req(canon);ck(x[0]==200 and b'FIX-A' in x[2] and (canon+'?doc=cobertura').encode() in x[2] and (canon+'/desenho/a.svg').encode() in x[2],'view real pinada e links canonical')
  ck(b'FIX-FLAT' in req('/painel/auditoria')[2] and req('/painel/auditoria/cobertura.json')[2]==files('FLAT')['cobertura.json'],'legado nunca redireciona assets')
  ck(req('/painel/auditoria/cobertura.json?g='+a)[2]==files('FLAT')['cobertura.json'],'query g no legado nunca muda a fonte')
  x=req(canon,'HEAD');ck(x[0]==200 and x[2]==b'' and 'content-length' in x[1],'HEAD página transformada sem body')
  for asset,rel,mime in [('cobertura.json','cobertura.json','application/json'),('desenho/a.svg','desenhos/a.svg','image/svg+xml'),('archify/painel-visao-geral.html','archify/painel-visao-geral.html','text/html')]:
   x=req(canon+'/'+asset);h=req(canon+'/'+asset,'HEAD')
   ck(x[0]==200 and x[2]==fa[rel] and x[1]['content-type'].startswith(mime) and x[1]['x-content-type-options']=='nosniff' and 'noindex' in x[1]['x-robots-tag'] and 'no-store' in x[1]['cache-control'] and 'content-security-policy' in x[1] and int(x[1]['content-length'])==len(fa[rel]) and h[0]==200 and h[2]==b'' and h[1]['content-length']==x[1]['content-length'],'raw GET/HEAD/MIME/headers '+asset)
  ck(req('/painel/auditoria/g/'+('f'*64))[0]==404 and req(canon+'/../secret')[0]==404 and req(canon+'/docs/leia-me.html')[0]==404,'ID ausente e path não permitido 404')
  x=req(canon,'POST');ck(x[0]==405 and x[1]['allow']=='GET, HEAD','rota nova GET/HEAD somente')
  state(store,'current',b);ck(req(canon+'/cobertura.json')[2]==fa['cobertura.json'] and b'FIX-B' in req('/painel/auditoria/g/'+b)[2],'geração A retida após B')
  state(store,'current','flat');ck(req('/painel/auditoria/atual')[1]['location']=='/painel/auditoria','rollback flat explícito')
  state(store,'current','bad');ck(req('/painel/auditoria/atual')[0]==503,'pointer inválido 503')
  p=store/'releases'/a/'cobertura.json';p.chmod(0o600);p.write_bytes(b'bad');p.chmod(0o400);x=req(canon+'/cobertura.json');ck(x[0]==503 and b'bad' not in x[2],'hash adulterado 503 antes de headers')
  (d/'revoked').touch();ck(req(canon+'/cobertura.json')[0]==403,'sessão revogada no mock DB 403')
  print(n,'HTTP checks')
 finally:
  proc.terminate();proc.wait(timeout=5);log.close()
  for p in store.rglob('*'):
   if p.is_dir() and not p.is_symlink():p.chmod(0o700)
