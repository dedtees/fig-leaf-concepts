# side-by-side crop: python3 sbs.py W y0 y1 [mock_y0] out.png
import sys
from PIL import Image
w=int(sys.argv[1]); y0=int(sys.argv[2]); y1=int(sys.argv[3]); my0=int(sys.argv[4]) if len(sys.argv)>5 else y0; out=sys.argv[-1]
a=Image.open(f'/tmp/cmp/out/ref-{w}.png'); b=Image.open(f'/tmp/cmp/out/mock-{w}.png')
h=y1-y0
A=a.crop((0,y0,w,y1)); B=b.crop((0,my0,w,my0+h))
gap=8 if w<600 else 16
im=Image.new('RGB',(w*2+gap,h),(255,0,255)); im.paste(A,(0,0)); im.paste(B,(w+gap,0))
scale=min(1.0, 1600/(w*2+gap))
if scale<1: im=im.resize((int(im.width*scale),int(im.height*scale)))
im.save(out)
