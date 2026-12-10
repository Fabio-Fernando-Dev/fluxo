"""Mantém as traduções em lang/{pt_BR,en,es}.json (D19, D84).

Parte dos arquivos atuais, junta as chaves de um arquivo de novidades (se
houver) e regrava os três arquivos em ordem alfabética. Também lista as
chaves usadas no código que ainda não têm tradução e as que não são mais usadas.

Uso, na raiz do projeto:

    python3 scripts/traducoes.py                 # só confere
    python3 scripts/traducoes.py novas.json      # junta as chaves novas

O arquivo de novidades é um JSON com a chave em pt-BR e [inglês, espanhol]:

    {"Adicionar lista": ["Add list", "Añadir lista"], "Chave antiga": null}

Valor null apaga a chave.
"""
import glob, json, os, re, sys

# Caminho do arquivo de novidades relativo a onde o script foi chamado.
ARQUIVO_NOVAS = os.path.abspath(sys.argv[1]) if len(sys.argv) > 1 else None

# Sempre a partir da raiz do projeto, onde quer que o script seja chamado.
os.chdir(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))

def ler(nome):
    with open(f'lang/{nome}.json') as f:
        return json.load(f)

en, es = ler('en'), ler('es')
T = {k: (en[k], es[k]) for k in ler('pt_BR')}

# chave (pt-BR): (en, es)
NOVAS = {}
if ARQUIVO_NOVAS:
    with open(ARQUIVO_NOVAS) as f:
        NOVAS = json.load(f)
# Valor null em NOVAS apaga a chave.
for k, v in NOVAS.items():
    if v is None:
        T.pop(k, None)
    else:
        T[k] = tuple(v)

# Chaves usadas de forma dinâmica: nomes dos papéis padrão, via $t(papel.nome).
DINAMICAS = {'Gerente', 'Supervisor', 'Usuário', 'Leitor'}

pad = [
    r"\$t(?:Choice)?\(\s*'((?:[^'\\]|\\.)*)'", r"\btrans\(\s*'((?:[^'\\]|\\.)*)'", r"__\(\s*'((?:[^'\\]|\\.)*)'",
    r"AcaoRecusada\(\s*'((?:[^'\\]|\\.)*)'",
    r"(?:title|label|description|buttonText|loadingLabel|separator)\s*:\s*'((?:[^'\\]|\\.)*)'",
    r'<Head title="([^"]*)"', r'\b(?:label|loading-label|separator)="([^"]*)"',
    # Texto padrão de uma propriedade: $t(props.label ?? 'Texto').
    r"\$t\([^()']*\?\?\s*'((?:[^'\\]|\\.)*)'",
]
arqs = (glob.glob('resources/js/pages/**/*.vue', recursive=True) + glob.glob('resources/js/components/**/*.vue', recursive=True)
        + glob.glob('resources/js/layouts/**/*.vue', recursive=True) + glob.glob('resources/js/composables/*.ts')
        + glob.glob('app/**/*.php', recursive=True))
usadas = set()
for a in arqs:
    s = open(a).read()
    for p in pad:
        # "label:" em PHP é argumento nomeado (rótulos fixos do terminal), não texto da tela.
        if a.endswith('.php') and p.startswith('(?:title|label'):
            continue
        for m in re.finditer(p, s):
            usadas.add(m.group(1).replace("\\'", "'"))
# Valores entre aspas simples em atributos com $t(...) aparecem como "$t('...')": ignora esses falsos positivos.
faltando = sorted(k for k in usadas if k and k not in T and '$t(' not in k)
sobrando = sorted(k for k in T if k not in usadas and k not in DINAMICAS)
print('faltando:', faltando)
print('sem uso:', sobrando)

# Os marcadores (:nome, :data…) precisam ser os mesmos nos três idiomas.
marcadores = lambda texto: sorted(set(re.findall(r':[a-z_]+', texto)))
for k, (ingles, espanhol) in T.items():
    if not (marcadores(k) == marcadores(ingles) == marcadores(espanhol)):
        print('marcadores diferentes:', k)

def grava(nome, d):
    with open(f'lang/{nome}.json', 'w') as f:
        json.dump(dict(sorted(d.items())), f, ensure_ascii=False, indent=4)
        f.write('\n')

grava('pt_BR', {k: k for k in T})
grava('en', {k: v[0] for k, v in T.items()})
grava('es', {k: v[1] for k, v in T.items()})
print(len(T), 'chaves')
