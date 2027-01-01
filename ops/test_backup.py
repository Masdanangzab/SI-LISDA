import unittest, tempfile, pathlib, json, tarfile, io
from backup import manifest, verify, extract, copy_tree
class TestBackup(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory(); self.addCleanup(self.tmp.cleanup); self.root=pathlib.Path(self.tmp.name); self.payload=self.root/'payload'; self.payload.mkdir(); (self.payload/'local').mkdir(); (self.payload/'ipm-private').mkdir(); (self.payload/'database.sql').write_text('synthetic'); (self.payload/'local'/'photo').write_bytes(b'abc'); (self.payload/'manifest.json').write_text(json.dumps({'files':manifest(self.payload)}))
    def test_valid(self): self.assertEqual(verify(self.payload),2)
    def test_changed(self):
        (self.payload/'local'/'photo').write_bytes(b'xyz'); self.assertRaises(ValueError,verify,self.payload)
    def test_missing(self):
        (self.payload/'local'/'photo').unlink(); self.assertRaises(ValueError,verify,self.payload)
    def test_extra(self):
        (self.payload/'local'/'extra').touch(); self.assertRaises(ValueError,verify,self.payload)
    def test_symlink(self):
        (self.payload/'local'/'link').symlink_to('/etc/passwd'); self.assertRaises(ValueError,copy_tree,self.payload/'local',self.root/'copy')
    def test_traversal(self):
        a=self.root/'bad.tar.gz'
        with tarfile.open(a,'w:gz') as t:
            m=tarfile.TarInfo('../escape'); m.size=1; t.addfile(m,io.BytesIO(b'x'))
        self.assertRaises(ValueError,extract,a,self.root/'target')
    def test_roundtrip(self):
        a=self.root/'ok.tar.gz'; dst=self.root/'restored'; dst.mkdir()
        with tarfile.open(a,'w:gz') as t:
            for p in self.payload.iterdir(): t.add(p,arcname=p.name)
        self.assertEqual(extract(a,dst),2)
if __name__=='__main__': unittest.main()
