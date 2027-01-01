# Membuat logo dan ikon SI-LISDA. Gambar halaman depan (silisda-hero*.webp) berasal dari pengguna, latarnya dihapus. Butuh: pip install fonttools brotli
from fontTools.ttLib import TTFont
from fontTools.varLib.instancer import instantiateVariableFont as inst
from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
P='public/'  # jalankan dari akar proyek
GRAD='<linearGradient id="g" x1="0" y1="0" x2=".6" y2="1"><stop stop-color="#56c8fa"/><stop offset="1" stop-color="#0b74b8"/></linearGradient>'
SH='M32 3.5c1 0 1.9.2 2.8.5l17.3 6.1c2.4.8 3.9 3 3.9 5.5V31c0 14.700-9.600 24.300-21.800 29.200a6 6 0 0 1-4.400 0C17.600 55.300 8 45.700 8 31V15.600c0-2.500 1.500-4.700 3.900-5.500L29.200 4c.9-.3 1.800-.5 2.800-.5z'
IN='<circle cx="32" cy="20" r="6.400" fill="{c}"/><g fill="none" stroke="{c}" stroke-width="4.600" stroke-linecap="round"><path d="M18.500 36.500q13.500-9.500 27 0"/><path d="M21.500 44q10.500-7.500 21 0"/><path d="M26 51q6-4.200 12 0"/></g>'
MARK=f'<path d="{SH}" fill="url(#g)"/>'+IN.format(c='#fff')
open(P+'silisda-icon.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs>{GRAD}</defs>{MARK}</svg>')
def text(t,wt,size,x,y,fill,sp=0):
    f=inst(TTFont('public/fonts/jakarta.woff2'),{'wght':wt}); gs=f.getGlyphSet(); cm=f.getBestCmap(); k=size/f['head'].unitsPerEm; d=''
    for ch in t:
        n=cm[ord(ch)]; p=SVGPathPen(gs,lambda v:('%.1f'%v).rstrip('0').rstrip('.')); gs[n].draw(TransformPen(p,(k,0,0,-k,x,y))); d+=p.getCommands(); x+=gs[n].width*k+sp
    return f'<path fill="{fill}" d="{d}"/>',x
a,x1=text('SI-LISDA',800,34,76,35,'#0b74b8',-.3); b,x2=text('Sistem Informasi Linmas Satu Data',600,11.5,77,53,'#56687a')
w=int(max(x1,x2))+4
LOGO=f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 {w} 64" role="img" aria-label="SI-LISDA, Sistem Informasi Linmas Satu Data"><defs>{GRAD}</defs>{MARK}{a}{b}</svg>'
open(P+'silisda-logo.svg','w').write(LOGO)
open('resources/brand/ikon-aplikasi.svg','w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs>{GRAD}</defs><rect width="64" height="64" fill="#fff"/><g transform="translate(5.800 5.800) scale(.82)">{MARK}</g></svg>')
