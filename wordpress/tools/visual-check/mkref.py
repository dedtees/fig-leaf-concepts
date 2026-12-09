import re,sys
src=open('index.html',encoding='utf-8').read()
# drop review bar
src=re.sub(r'<nav class="review-bar".*?</nav>','',src,flags=re.S)
src=src.replace('<script src="review/review.js" defer></script>','')
# carriers: A-Z by name, no links
lis=re.findall(r'<li class="hs-carrier hs-reveal">.*?</li>',src,flags=re.S)
def fix(li):
    img=re.search(r'<img [^>]*>',li).group(0); name=re.search(r'hs-carrier__name">([^<]*)',li).group(1)
    return name,'<li class="hs-carrier hs-reveal">%s<span class="hs-carrier__name">%s</span></li>'%(img,name)
items=sorted((fix(l) for l in lis),key=lambda x:x[0].lower())
block=re.search(r'<ul class="hs-carriers__grid">.*?</ul>',src,flags=re.S).group(0)
src=src.replace(block,'<ul class="hs-carriers__grid">\n'+'\n'.join(i[1] for i in items)+'\n</ul>')
src=src.replace('from general liability and business owners policies to commercial auto, workers comp and employee benefits.','from general liability and commercial auto to workers comp and employee benefits.')
src=src.replace('<li><a href="business-owners-policy/">Business Owners Policy</a></li>','')
src=src.replace('<html data-office','<html class="fla-bar" data-office')
open('approved-ref.html','w',encoding='utf-8').write(src)
print(len(lis),[i[0] for i in items][:5])
