<?php
/* PDF das declarações. Abre numa guia nova: monta as folhas A4 (iguais ao modelo do Word),
   gera o PDF no navegador e troca a guia pelo próprio PDF, pronto para Ctrl+P.
   ?turma=ID (todos os alunos) ou ?aluno=ID · &data=AAAA-MM-DD */
require __DIR__ . '/app/carregar.php';
exigir_login();

[$turma, $alunos, $data] = carregar_pedido();
$um = count($alunos) === 1;
$titulo = $um ? 'Declaração - ' . $alunos[0]['nome'] : 'Declarações - ' . $turma['turma'];
$n = fn(string $v) => '<b>' . e($v) . '</b>';
?><!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($titulo) ?></title>
<link rel="icon" href="assets/img/favicon.png" type="image/png">
<link href="<?= asset('assets/css/declaracao.css') ?>" rel="stylesheet">
</head>
<body class="dc-pdf">

<div class="dc-gerando" id="gerando" role="status" aria-live="polite">
    <div class="dc-gerando-caixa">
        <span class="dc-giro" aria-hidden="true"></span>
        <b id="gerandoTxt">Gerando o PDF…</b>
        <small><?= e($um ? $alunos[0]['nome'] : $turma['turma'] . ' · ' . count($alunos) . ' declaração(ões)') ?></small>
    </div>
</div>
<p class="dc-falhou" id="falhou" hidden>Não foi possível montar o PDF neste navegador. As declarações estão abaixo: aperte <b>Ctrl+P</b> para imprimir ou salvar em PDF.</p>

<div class="dc-folhas" id="folhas">
<?php foreach ($alunos as $a): $c = campos_declaracao($a, $turma, $data); ?>
<section class="dc-folha"><div class="dc-pagina">
    <header class="dc-cab">
        <img src="assets/img/brasao-eefti.png" alt="" width="152" height="157">
        <p>ESTADO DO CEARÁ</p>
        <p>PREFEITURA MUNICIPAL DE BOA VIAGEM</p>
        <p>SECRETARIA DE EDUCAÇÃO</p>
        <p><b>EEFTI TERESINHA CAVALCANTE DANTAS</b></p>
        <p>Rodovia Presidente Juscelino Kubitschek – Br 020 – Km 211, Anafuê</p>
        <p class="cb">BOA VIAGEM – CE</p>
        <p class="cb">INEP: 23285451</p>
        <p class="cb">EMAIL: <u class="lk">eeftiteresinhacd@gmail.com</u></p>
    </header>
    <p class="vazio">&nbsp;</p>
    <p class="j">Declaro para os devidos fins que o(a) aluno(a) <?= $n($c['nome']) ?>,</p>
    <p class="j">está regularmente matriculado(a) na Escola <?= $n($c['escola']) ?>,</p>
    <p class="j">matrícula SIGE nº <?= $n($c['matricula']) ?> <i>(somente para escolas públicas)</i>, no 9º ano do Ensino Fundamental, atualmente, cursando o último bimestre letivo. Dessa forma, informamos a média aritmética de todos os componentes curriculares cursados pelo(a) referido(a) estudante até o último bimestre do corrente ano letivo.</p>
    <table class="dc-tab">
        <colgroup><col style="width:85.9mm"><col style="width:54.1mm"></colgroup>
        <thead><tr><th>DISCIPLINAS</th><th>MÉDIA DAS NOTAS DO 9º<br>ANO ATÉ O ÚLTIMO<br>BIMESTRE</th></tr></thead>
        <tbody>
        <?php foreach (DISCIPLINAS as $k => $rotulo): ?>
            <tr><td><?= e($rotulo) ?></td><td class="v"><?= e($c[$k]) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="vazio">&nbsp;</p>
    <p>Boa Viagem – CE, <?= e($c['data_extenso']) ?>.</p>
    <p class="vazio">&nbsp;</p>
    <div class="dc-assina">
        <p>_________________________________________</p>
        <p>Diretor(a) Escolar</p>
        <p class="vazio">&nbsp;</p>
        <p>_________________________________________</p>
        <p>Secretário(a) Escolar</p>
    </div>
</div></section>
<?php endforeach; ?>
</div>

<script src="<?= asset('assets/vendor/pdf/html-to-image.js') ?>"></script>
<script src="<?= asset('assets/vendor/pdf/pdf-lib.min.js') ?>"></script>
<script>
(async () => {
  const txt = document.getElementById('gerandoTxt'), titulo = <?= json_encode($titulo, JSON_UNESCAPED_UNICODE) ?>;
  try {
    await document.fonts.ready;
    await Promise.all([...document.images].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
    const { PDFDocument } = PDFLib, pdf = await PDFDocument.create(), MM = 72 / 25.4, W = 210 * MM, H = 297 * MM;
    const pags = [...document.querySelectorAll('.dc-pagina')];
    for (let i = 0; i < pags.length; i++) {
      txt.textContent = 'Gerando o PDF… ' + (i + 1) + ' de ' + pags.length;
      const jpg = await htmlToImage.toJpeg(pags[i], { pixelRatio: 2.5, quality: 0.92, backgroundColor: '#ffffff', skipFonts: true });
      pdf.addPage([W, H]).drawImage(await pdf.embedJpg(jpg), { x: 0, y: 0, width: W, height: H });
    }
    pdf.setTitle(titulo, { showInWindowTitleBar: true });
    pdf.setAuthor('EEFTI Teresinha Cavalcante Dantas');
    const arq = new File([await pdf.save()], titulo + '.pdf', { type: 'application/pdf' });
    location.replace(URL.createObjectURL(arq));   // a guia vira o PDF: é só apertar Ctrl+P
  } catch (e) {
    console.error(e);
    document.getElementById('gerando').hidden = true;
    document.getElementById('falhou').hidden = false;
  }
})();
</script>
</body>
</html>
