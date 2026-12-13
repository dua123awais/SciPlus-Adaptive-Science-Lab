"""Python 3.9+ standard library. Train on questions.txt only, then evaluate."""
import re, math, json, csv, sys
from pathlib import Path
from collections import Counter
root=Path(__file__).resolve().parent
stop=set("a an am are at be can do does for from how i in is it my of on the this to what when where why will with and if through into as".split())
def tokens(text):
    return [w for w in re.findall('[a-z]+',text.lower()) if w not in stop]
def rows(file):
    for line in (root/file).read_text(encoding='utf8').splitlines():
        yield line.split('|')
counts={}; keys={}; train=[]
for label,words,*examples in rows('questions.txt'):
    keys[label]=words.split()
    train.extend(examples)
    counts[label]=Counter(tokens(' '.join(examples)))
vocab=sorted(set().union(*counts.values()))
weights={c:{w:math.log((n[w]+1)/(sum(n.values())+len(vocab))) for w in vocab} for c,n in counts.items()}
model=dict(weights=weights,stop=sorted(stop))
(root/'public'/'sciguide.js').write_text('const sciModel='+json.dumps(model,separators=(',',':'))+';\n'+(root/'predict.js').read_text(encoding='utf8'),encoding='utf8')
def predict(text,baseline=False):
    ws=tokens(text)
    if baseline:
        scores={c:sum(w in ws for w in keywords) for c,keywords in keys.items()}
    else:
        scores={c:sum(table.get(w,0) for w in ws) for c,table in weights.items()}
    top=max(scores.values())
    winners=[c for c in scores if scores[c]==top]
    return winners[0] if len(winners)==1 else 'other'
test=[(q,c) for c,*examples in rows('test.txt') for q in examples]
assert len(train)==60 and len(test)==36 and len(set(train+[q for q,c in test]))==96
results=[(q,c,predict(q,True),predict(q)) for q,c in test]
with (root/'results.csv').open('w',newline='',encoding='utf8') as f:
    writer=csv.writer(f);writer.writerow(['question','expected','keyword','naive_bayes']);writer.writerows(results)
print('Training questions:',len(train),'Test questions:',len(test),'Vocabulary:',len(vocab))
for i,name in [(2,'Keywords'),(3,'Naive Bayes')]:
    hits=sum(row[i]==row[1] for row in results)
    print(name,hits,'/',len(test),f'{hits/len(test):.1%}')
    for c in counts:
        print(c,sum(r[1]==c and r[i]==c for r in results),'/ 6')
print('Misclassified by Naive Bayes:')
for q,c,b,p in results:
    if p!=c: print(q,'expected',c,'predicted',p)
if len(sys.argv)>1:print('New question:',predict(' '.join(sys.argv[1:])))
