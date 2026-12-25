"""No network/credentials; fixture-only validation shared by offline and MySQL proof."""
import ipaddress,os,re
from phase2_fixture import Recusa

def permitido():
    return (os.environ.get('GITHUB_ACTIONS')=='true' and os.environ.get('RUNNER_ENVIRONMENT')=='github-hosted'
        and os.environ.get('RUNNER_OS')=='Linux' and os.environ.get('GITHUB_REPOSITORY')=='joao-fanara/lupalegal'
        and os.environ.get('GITHUB_EVENT_NAME') in ('push','pull_request') and os.environ.get('LUPA_PHASE2_MYSQL57_CI')=='1'
        and not any(k.startswith('DOERJ_') for k in os.environ))
def esquema_seguro(x):
    if not isinstance(x,str) or not re.fullmatch(r'lupaph57[0-9a-f]{24}',x):raise Recusa('schema fixture inválido')
    return x
def usuario_seguro(x):
    if not isinstance(x,str) or not re.fullmatch(r'lph57_[0-9a-f]{24}',x):raise Recusa('role fixture inválido')
    return x
def gateway_seguro(x):
    try:ip=ipaddress.IPv4Address(x)
    except (ValueError,TypeError):raise Recusa('gateway fixture inválido') from None
    if not isinstance(x,str) or str(ip)!=x or not any(ip in ipaddress.IPv4Network(n) for n in ('10.0.0.0/8','172.16.0.0/12','192.168.0.0/16')):raise Recusa('gateway fixture inválido')
    return x
def host_seguro(host,gateway):
    if host not in ('localhost','127.0.0.1',gateway_seguro(gateway)):raise Recusa('peer fixture divergente')
    # Validate gateway even for loopback.
    gateway_seguro(gateway);return host
def peer_admin(identidade,gateway):
    if not isinstance(identidade,str) or not identidade.startswith('root@') or identidade.count('@')!=1:raise Recusa('admin fixture inválido')
    return host_seguro(identidade.split('@')[1],gateway)
def grants_esperados(schema):
    s='`'+esquema_seguro(schema)+'`'
    return {'GRANT USAGE ON *.*','GRANT SELECT ON '+s+'.*','GRANT INSERT, UPDATE ON '+s+'.`derivado`','GRANT INSERT ON '+s+'.`ledger`','GRANT UPDATE ON '+s+'.`gate`'}
def verificar_grants(vals,schema):
    if len(vals)!=5 or any(not isinstance(g,str) or ' TO ' not in g or 'WITH GRANT OPTION' in g or 'GRANT ROLE' in g for g in vals):raise Recusa('privilégios fixture divergentes')
    if {g.split(' TO ',1)[0] for g in vals}!=grants_esperados(schema):raise Recusa('privilégios fixture divergentes')

# Exact official image version only; neither HostGator client nor another server proves this.
def versao_segura(v):
    if not isinstance(v,str) or not re.fullmatch(r'5\.7\.44(?:-log)?',v):raise Recusa('MySQL oficial 5.7.44 obrigatório')
    return v
SHARED_READ=' LOCK IN SHARE MODE'
SESSION_READBACK='SELECT @@tx_isolation,@@tx_read_only,@@innodb_lock_wait_timeout,@@max_execution_time'
def verificar_sessao(row,read_only):
    if tuple(row)!=('REPEATABLE-READ',int(read_only),1,3000):raise Recusa('sessão fixture 5.7 divergente')
