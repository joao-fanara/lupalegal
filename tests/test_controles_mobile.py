from pathlib import Path
import subprocess,re,unittest
from html.parser import HTMLParser
ROOT=Path(__file__).resolve().parents[1]
class Nav(HTMLParser):
    def __init__(self):super().__init__();self.inside=False;self.links=[]
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='nav' and a.get('class')=='abas':self.inside=True
        if tag=='a' and self.inside:self.links.append(a)
    def handle_endtag(self,tag):
        if tag=='nav':self.inside=False
class Controls(unittest.TestCase):
    def test_real_view_filters(self):
        expected=['/painel/alerj-licitacoes','/painel/alerj-licitacoes?f=ativas','/painel/alerj-licitacoes?f=suspensas','/painel/alerj-licitacoes?f=todas']
        for i,k in enumerate(['abertas','ativas','suspensas','todas']):
            with self.subTest(k=k):
                r=subprocess.run(['php',str(ROOT/'tests/provar_controles_mobile.php'),'alerj',k],check=True,capture_output=True);self.assertFalse(r.stderr,r.stderr.decode());s=r.stdout.decode('utf-8');n=Nav();n.feed(s)
                self.assertEqual([a['href'] for a in n.links],expected)
                self.assertEqual([j for j,a in enumerate(n.links) if a.get('aria-current')=='page'],[i])
                self.assertEqual(n.links[0]['aria-label'],'Abertas (ativas, sess\u00e3o de hoje em diante)')
                self.assertIn('>Abertas</a>',s);self.assertIn('Licitacao XYZ 001',s);self.assertIn('R$ 12.345,67',s)
    def test_css_shared_controls(self):
        css=(ROOT/'public/assets/css/painel.css').read_text(encoding='utf-8')
        self.assertIn('min-height:44px',css);self.assertIn('nav.abas { display:grid;',css);self.assertIn('grid-template-columns:repeat(2,minmax(0,1fr))',css);self.assertIn('box-shadow:inset 0 -3px 0 var(--ciano)',css);self.assertIn('a.botao, button.botao, .botao-copiar, nav.abas { display:none; }',css)
if __name__=='__main__':unittest.main()
