<?php
/* Declarações em tela (folhas A4 iguais ao modelo do Word): baixar em PDF ou imprimir.
   ?turma=ID ou ?aluno=ID · &data=AAAA-MM-DD · &pdf=1 já começa a baixar o PDF ao abrir. */
require __DIR__ . '/app/carregar.php';
exigir_login();

[$turma, $alunos, $data] = carregar_pedido();
$um = count($alunos) === 1;
$nomePdf = $um ? 'Declaracao ' . $alunos[0]['nome'] : 'Declaracoes ' . $turma['turma'];
$nomePdf = trim(preg_replace('/[^\pL\pN\- ]+/u', '', $nomePdf)) . '.pdf';
$qs = ($um ? 'aluno=' . (int)$alunos[0]['id'] : 'turma=' . (int)$turma['id']) . '&data=' . $data->format('Y-m-d');
$voltar = $um ? 'aluno.php?id=' . (int)$alunos[0]['id'] : 'turma.php?id=' . (int)$turma['id'];

/* texto com **negrito** → HTML escapado */
$n = fn(string $v) => '<b>' . e($v) . '</b>';

topo($um ? 'Declaração' : 'Declarações', $um ? $alunos[0]['nome'] . ' · ' . $turma['turma'] : $turma['turma'] . ' · ' . count($alunos) . ' declaração(ões)',
     '<a class="btn btn-light" href="' . e($voltar) . '"><i class="bi bi-arrow-left"></i>Voltar</a>'); ?>
<link href="assets/css/declaracao.css?v=<?= VERSAO ?>" rel="stylesheet">

<div class="dc-barra nao-imprimir">
    <button class="btn btn-primary" type="button" id="btPdf"><i class="bi bi-file-earmark-pdf"></i><span>Baixar PDF</span></button>
    <a class="btn btn-light" href="baixar.php?<?= e($qs) ?>"><i class="bi bi-file-earmark-word"></i>Baixar Word</a>
    <button class="btn btn-light" type="button" onclick="window.print()"><i class="bi bi-printer"></i>Imprimir</button>
    <small id="pdfStatus" class="dc-status"><i class="bi bi-info-circle"></i>Prévia: é assim que sai no papel.</small>
</div>

<div class="dc-folhas" id="folhas">
<?php foreach ($alunos as $a): $c = campos_declaracao($a, $turma, $data); ?>
<section class="dc-folha"><div class="dc-pagina">
    <header class="dc-cab">
        <img src="assets/img/brasao-eefti.png" alt="" width="273" height="358">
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
        <p>Nome do(a) diretor(a)</p>
        <p>Carimbo do diretor(a)</p>
        <p>_________________________________________</p>
        <p>Nome do(a) secretário(a)</p>
        <p>Carimbo do secretário(a)</p>
    </div>
</div></section>
<?php endforeach; ?>
</div>

<script src="assets/vendor/pdf/html-to-image.js"></script>
<script src="assets/vendor/pdf/pdf-lib.min.js"></script>
<script>
(() => {
  const bt = document.getElementById('btPdf'), st = document.getElementById('pdfStatus'), nome = <?= json_encode($nomePdf, JSON_UNESCAPED_UNICODE) ?>;
  const aviso = (ic, txt) => { st.innerHTML = '<i class="bi bi-' + ic + '"></i>' + txt; };
  /* cabe na tela do celular sem mudar o tamanho real da folha */
  const folhas = document.getElementById('folhas');
  function ajustar() { const larg = folhas.parentElement.clientWidth, a4 = 210 * 96 / 25.4 + 2;
    folhas.style.zoom = larg < a4 ? (larg / a4).toFixed(3) : ''; }
  addEventListener('resize', ajustar); ajustar();

  async function gerarPdf() {
    if (bt.disabled) return; bt.disabled = true; const z = folhas.style.zoom; folhas.style.zoom = '';
    try {
      await document.fonts.ready;
      await Promise.all([...document.images].map(i => i.complete ? 0 : new Promise(r => { i.onload = i.onerror = r; })));
      const { PDFDocument } = PDFLib, pdf = await PDFDocument.create(), MM = 72 / 25.4, W = 210 * MM, H = 297 * MM;
      const pags = [...document.querySelectorAll('.dc-pagina')];
      for (let i = 0; i < pags.length; i++) {
        aviso('hourglass-split', 'Gerando o PDF… ' + (i + 1) + ' de ' + pags.length);
        const jpg = await htmlToImage.toJpeg(pags[i], { pixelRatio: 2.5, quality: 0.92, backgroundColor: '#ffffff', skipFonts: true, cacheBust: false });
        const img = await pdf.embedJpg(jpg);
        pdf.addPage([W, H]).drawImage(img, { x: 0, y: 0, width: W, height: H });
      }
      pdf.setTitle(nome.replace(/\.pdf$/, ''));
      const url = URL.createObjectURL(new Blob([await pdf.save()], { type: 'application/pdf' })), a = document.createElement('a');
      a.href = url; a.download = nome; document.body.appendChild(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(url), 5000);
      aviso('check-circle-fill', 'PDF baixado: ' + nome);
    } catch (e) {
      aviso('exclamation-octagon-fill', 'Não deu para gerar o PDF (' + (e && e.message || e) + '). Use "Imprimir" e escolha "Salvar como PDF".');
    } finally { folhas.style.zoom = z; bt.disabled = false; }
  }
  bt.addEventListener('click', gerarPdf);
  <?php if (!empty($_GET['pdf'])): ?>addEventListener('load', gerarPdf);<?php endif; ?>
})();
</script>
<?php rodape();
