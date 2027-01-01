# Membuat logo, ikon, dan ilustrasi SI-LISDA. Butuh: pip install fonttools brotli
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
# ilustrasi halaman masuk: pesisir, perbukitan, dan pos ronda
def cloud(x,y,s,o=1): return f'<g transform="translate({x} {y}) scale({s})" opacity="{o}"><path fill="#fff" d="M0 60c0-22 18-36 38-34C46 6 70-4 92 4c16 6 26 18 29 32 24-4 45 10 45 30z"/><path fill="#dff1fc" d="M0 60c30 6 130 10 166 6 0 8-6 12-14 12H16C6 78 0 70 0 60z"/></g>'
def man(x,y,s): return f'<g transform="translate({x} {y}) scale({s})"><ellipse cx="0" cy="152" rx="40" ry="7" fill="#0a4f80" opacity=".22"/><path fill="#33566f" d="M-17 92h15l1 56h-17zM2 92h15l1 56H1z"/><path fill="#16384f" d="M-20 146h20v7h-22c0-4 0-6 2-7zM0 146h20c2 1 2 3 2 7H0z"/><path fill="#0b74b8" d="M-22 40c0-9 8-13 22-13s22 4 22 13l2 56h-48z"/><path fill="#0a5f99" d="M8 28c9 2 14 6 14 12l2 56H6z"/><path fill="#0b74b8" d="M-22 38c-8 4-11 18-12 40l9 1 7-28zM22 38c8 4 11 18 12 40l-9 1-7-28z"/><circle cx="-29" cy="82" r="5.500" fill="#c99b7b"/><circle cx="29" cy="82" r="5.500" fill="#b98a69"/><path fill="#16384f" d="M-24 78h48v8h-48z"/><path fill="#fff" d="M-4 78h8v8h-8z"/><path fill="#b98a69" d="M-5 18H6v12H-5z"/><circle cx="0" cy="11" r="13" fill="#c99b7b"/><path fill="#0a5f99" d="M-15 7c0-13 8-18 16-18S15-6 15 5L21 9H-15z"/><path fill="#fff" d="M-3-4h7v6l-3.500 3L-3 2z"/></g>'
H=f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 1100" preserveAspectRatio="xMidYMax slice"><defs>
<linearGradient id="s" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#8fd6fb"/><stop offset=".62" stop-color="#e9f7ff"/></linearGradient>
<linearGradient id="w" x1="0" y1="0" x2="0" y2="1"><stop stop-color="#9ddcf9"/><stop offset="1" stop-color="#38aee8"/></linearGradient>
<linearGradient id="r" x1="0" y1="0" x2="1" y2="0"><stop stop-color="#1d93d6"/><stop offset="1" stop-color="#0b6aa8"/></linearGradient></defs>
<path fill="url(#s)" d="M0 0h1000v1100H0z"/><circle cx="770" cy="420" r="120" fill="#fff" opacity=".45"/><circle cx="770" cy="420" r="78" fill="#fff"/>
{cloud(70,400,1.25)}{cloud(560,300,.8,.8)}{cloud(800,500,1.1)}{cloud(330,520,.6,.7)}
<path fill="#c3e5f7" d="M0 690c90-70 170-120 250-90 60 22 100-50 180-70 90-22 150 60 230 50 90-12 130-60 200-40 70 20 100 60 140 70v140H0z"/>
<path fill="#98cfec" d="M0 740c80-50 140-90 220-66 70 20 120-26 190-20 90 8 130 60 210 50s150-70 230-50c70 18 110 50 150 56v80H0z"/>
<path fill="url(#w)" d="M0 750h1000v200H0z"/><g stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".7"><path d="M60 790h110M210 812h60M640 782h130M810 806h70M470 800h70M350 838h120"/></g>
<g transform="translate(-250 0)"><path fill="#f8fcff" d="M352 742c40 4 70-30 74-96 30 32 40 70 30 96z"/><path fill="#cfe8f7" d="M420 742v-96c-20 20-58 56-66 96z"/><path fill="#33566f" d="M330 748h150l-20 30H352z"/><path fill="#fff" d="M330 748h150l-4 7H335z"/></g>
<path fill="#6dbbe4" d="M0 860c180-50 360-34 520-14s330 20 480-26v280H0z"/><path fill="#4aa5d8" d="M0 930c220-46 420-30 600-4 150 20 290 10 400-20v194H0z"/>
<g><ellipse cx="715" cy="962" rx="235" ry="20" fill="#0a4f80" opacity=".25"/>
<path fill="#56788e" d="M540 690h20v262h-20zM872 690h20v262h-20z"/><path fill="#f4faff" d="M556 850h320v84H556z"/><path fill="#d3e7f4" d="M556 850h320v16H556zM708 866h16v68h-16z"/><path fill="#e4f2fb" d="M560 700h312v150H560z" opacity=".55"/><path fill="#33566f" d="M530 930h372v18H530z"/><path fill="#8fa6b5" d="M540 948h352v10H540z"/>
<path fill="url(#r)" d="M480 704 560 590h312l80 114z"/><path fill="#0a5f99" d="M480 704h472v16H480z"/><path fill="#56b9ec" d="M560 590h312l10 14H550z"/><g stroke="#0a5f99" stroke-width="3" opacity=".35"><path d="M620 604l-28 100M690 604l-10 100M760 604l10 100M824 604l34 100"/></g>
<path fill="#fff" d="M626 734h180v44H626z"/>{text("POS RONDA",800,23,646,764,"#0b74b8")[0]}
<path stroke="#33566f" stroke-width="3" d="M600 720v34"/><rect x="588" y="752" width="24" height="70" rx="12" fill="#7d97a7"/><path fill="#33566f" d="M597 766h6v42h-6z"/></g>
<path fill="#2f8fc8" d="M0 1010c200-40 480-40 1000 0v90H0z"/>{man(405,812,1.35)}{man(290,830,1.3)}</svg>'''
open(P+'silisda-hero.svg','w').write(H)
