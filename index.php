<?php
require_once __DIR__ . '/config.php';

$atracoes = [
    'Cama Elástica' => 5,
    'Piscina de Bolinhas' => 7,
    'Arena Gamer' => 8,
    'Escorregador Radical' => 6,
    'Espaço Criativo' => 10,
];

$mensagem = '';
$tipoMensagem = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'registrar') {
        $nome = trim($_POST['nome'] ?? '');
        $atracao = trim($_POST['atracao'] ?? 'Cama Elástica');
        $tempoMinutos = filter_var($_POST['tempo_minutos'] ?? 5, FILTER_VALIDATE_INT);

        if ($nome === '') {
            $mensagem = 'Por favor, informe o nome da pessoa antes de registrar a entrada.';
            $tipoMensagem = 'erro';
        } elseif ($tempoMinutos === false || $tempoMinutos < 5 || $tempoMinutos > 10) {
            $mensagem = 'O tempo determinado deve estar entre 5 e 10 minutos.';
            $tipoMensagem = 'erro';
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO sessoes (nome, atracao, duracao_min, entrada_em) VALUES (:nome, :atracao, :duracao_min, :entrada_em)'
            );
            $stmt->execute([
                ':nome' => $nome,
                ':atracao' => $atracao !== '' ? $atracao : 'Atração Geral',
                ':duracao_min' => $tempoMinutos,
                ':entrada_em' => date('Y-m-d H:i:s'),
            ]);
            header('Location: index.php?msg=registrado');
            exit;
        }
    } elseif ($acao === 'encerrar') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare(
                'UPDATE sessoes SET encerrado = 1, saida_em = :saida_em WHERE id = :id AND encerrado = 0'
            );
            $stmt->execute([
                ':saida_em' => date('Y-m-d H:i:s'),
                ':id' => $id,
            ]);
        }
        header('Location: index.php?msg=encerrado');
        exit;
    } elseif ($acao === 'remover') {
        $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM sessoes WHERE id = :id');
            $stmt->execute([':id' => $id]);
        }
        header('Location: index.php?msg=removido');
        exit;
    } elseif ($acao === 'limpar_concluidos') {
        $pdo->exec('DELETE FROM sessoes WHERE encerrado = 1');
        header('Location: index.php?msg=limpo');
        exit;
    }
}

if (isset($_GET['msg'])) {
    $mapaMsg = [
        'registrado' => ['Entrada registrada no MySQL! O cronômetro já começou.', 'sucesso'],
        'encerrado' => ['Saída registrada no painel.', 'info'],
        'removido' => ['Registro removido.', 'info'],
        'limpo' => ['Registros encerrados removidos.', 'info'],
    ];
    if (isset($mapaMsg[$_GET['msg']])) {
        [$mensagem, $tipoMensagem] = $mapaMsg[$_GET['msg']];
    }
}

// Endpoint JSON para atualização em tempo real do painel + alerta sonoro
if (isset($_GET['api']) && $_GET['api'] === 'status') {
    header('Content-Type: application/json; charset=utf-8');

    $agora = date('Y-m-d H:i:s');
    $stmt = $pdo->prepare(
        'UPDATE sessoes
         SET encerrado = 1, saida_em = TIMESTAMPADD(MINUTE, duracao_min, entrada_em)
         WHERE encerrado = 0
           AND TIMESTAMPADD(MINUTE, duracao_min, entrada_em) <= :agora'
    );
    $stmt->execute([':agora' => $agora]);

    $stmt = $pdo->query('SELECT * FROM sessoes ORDER BY encerrado ASC, entrada_em ASC');
    $rows = $stmt->fetchAll();

    $agora = time();
    $payload = [];

    foreach ($rows as $r) {
        $entradaTs = strtotime($r['entrada_em']);
        $saidaTs = !empty($r['saida_em']) ? strtotime($r['saida_em']) : null;
        $duracaoMin = (int)$r['duracao_min'];
        $duracaoSeg = $duracaoMin * 60;
        $encerrado = (int)$r['encerrado'] === 1;
        $encerradoAutomaticamente = $encerrado
            && $saidaTs !== null
            && $saidaTs === $entradaTs + $duracaoSeg;

        $fimReferencia = ($encerrado && $saidaTs !== null) ? $saidaTs : $agora;
        $permanenciaSeg = max(0, $fimReferencia - $entradaTs);
        $restanteSeg = $duracaoSeg - ($fimReferencia - $entradaTs);
        $esgotado = $encerradoAutomaticamente
            || (!$encerrado && ($agora - $entradaTs) >= $duracaoSeg);

        $payload[] = [
            'id' => (int)$r['id'],
            'nome' => $r['nome'],
            'atracao' => $r['atracao'],
            'entrada_hora' => date('H:i:s', $entradaTs),
            'saida_hora' => $saidaTs ? date('H:i:s', $saidaTs) : null,
            'duracao_min' => $duracaoMin,
            'permanencia_seg' => $permanenciaSeg,
            'restante_seg' => $restanteSeg,
            'esgotado' => $esgotado,
            'encerrado' => $encerrado,
        ];
    }

    echo json_encode([
        'agora_hora' => date('H:i:s', $agora),
        'sessoes' => $payload,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Painel de Tempo (MySQL) — Área de Brincadeira</title>
  <link rel="stylesheet" href="assets/style.css" />
</head>
<body>
  <header class="topbar">
    <div>
      <h1>Área de Brincadeira • Controle de Tempo (MySQL)</h1>
      <p class="subtitle">Registro de entrada, tempo por atração (5 a 10 min), destaque visual e alerta sonoro</p>
    </div>
    <div class="topbar-direita">
      <button type="button" id="btn-som" class="btn btn-som ativo" title="Ativar ou silenciar alerta sonoro">
        🔔 Som Ativo
      </button>
      <div class="relogio-box">
        <span>Horário atual</span>
        <strong id="relogio-atual"><?= date('H:i:s') ?></strong>
      </div>
    </div>
  </header>

  <?php if ($mensagem !== ''): ?>
    <div class="alerta alerta-<?= htmlspecialchars($tipoMensagem) ?>">
      <?= htmlspecialchars($mensagem) ?>
    </div>
  <?php endif; ?>

  <main class="container">
    <section class="card form-card">
      <h2>Registrar Entrada</h2>
      <form method="POST" action="index.php" class="form-grid">
        <input type="hidden" name="acao" value="registrar" />

        <div class="campo">
          <label for="nome">Nome da pessoa</label>
          <input type="text" id="nome" name="nome" placeholder="Ex.: Fabio Felipe" required autocomplete="off" />
        </div>

        <div class="campo">
          <label for="atracao">Atração</label>
          <select id="atracao" name="atracao">
            <?php foreach ($atracoes as $nomeAtracao => $tempoPadrao): ?>
              <option value="<?= htmlspecialchars($nomeAtracao) ?>" data-tempo="<?= $tempoPadrao ?>">
                <?= htmlspecialchars($nomeAtracao) ?> (padrão: <?= $tempoPadrao ?> min)
              </option>
            <?php endforeach; ?>
            <option value="Personalizada" data-tempo="5">Outra / Personalizada</option>
          </select>
        </div>

        <div class="campo">
          <label for="tempo_minutos">Tempo da sessão (5 a 10 min)</label>
          <input type="number" id="tempo_minutos" name="tempo_minutos" min="5" max="10" value="5" required />
        </div>

        <div class="campo acao-submit">
          <button type="submit" class="btn btn-primario">Iniciar Tempo</button>
        </div>
      </form>
    </section>

    <section class="card painel-card">
      <div class="painel-header">
        <div>
          <h2>Painel de Monitoramento</h2>
          <p class="legenda">
            <span class="dot dot-ok"></span> Em tempo
            <span class="dot dot-alerta"></span> Menos de 1 min restante
            <span class="dot dot-esgotado"></span> Tempo esgotado (destaque + som)
          </p>
        </div>
        <form method="POST" action="index.php" onsubmit="return confirm('Remover todos os registros já encerrados?');">
          <input type="hidden" name="acao" value="limpar_concluidos" />
          <button type="submit" class="btn btn-secundario">Limpar Encerrados</button>
        </form>
      </div>

      <div id="painel-lista" class="cards-grid">
        <p class="vazio">Carregando painel...</p>
      </div>
    </section>
  </main>

  <script>
    const selectAtracao = document.getElementById('atracao');
    const inputTempo = document.getElementById('tempo_minutos');
    const relogioEl = document.getElementById('relogio-atual');
    const painelEl = document.getElementById('painel-lista');
    const btnSom = document.getElementById('btn-som');

    let somAtivo = true;
    const jaAlertados = new Set();
    let audioCtx = null;

    function tocarBeepAlerta() {
      if (!somAtivo) return;
      try {
        if (!audioCtx) {
          audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        if (audioCtx.state === 'suspended') {
          audioCtx.resume();
        }
        const notas = [880, 1100, 880];
        notas.forEach((freq, i) => {
          const osc = audioCtx.createOscillator();
          const gain = audioCtx.createGain();
          osc.type = 'sine';
          osc.frequency.value = freq;
          gain.gain.setValueAtTime(0.18, audioCtx.currentTime + i * 0.18);
          gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + i * 0.18 + 0.15);
          osc.connect(gain);
          gain.connect(audioCtx.destination);
          osc.start(audioCtx.currentTime + i * 0.18);
          osc.stop(audioCtx.currentTime + i * 0.18 + 0.16);
        });
      } catch (e) {
        console.warn('Áudio bloqueado pelo navegador até interação do usuário.', e);
      }
    }

    btnSom.addEventListener('click', () => {
      somAtivo = !somAtivo;
      btnSom.classList.toggle('ativo', somAtivo);
      btnSom.textContent = somAtivo ? '🔔 Som Ativo' : '🔕 Som Mudo';
      if (somAtivo) tocarBeepAlerta();
    });

    // Desbloqueia AudioContext no primeiro clique na página
    document.addEventListener('click', () => {
      if (!audioCtx) {
        audioCtx = new (window.AudioContext || window.webkitAudioContext)();
      }
      if (audioCtx.state === 'suspended') {
        audioCtx.resume();
      }
    }, { once: true });

    selectAtracao.addEventListener('change', () => {
      const opt = selectAtracao.options[selectAtracao.selectedIndex];
      const tempoSugerido = parseInt(opt.getAttribute('data-tempo') || '5', 10);
      if (tempoSugerido >= 5 && tempoSugerido <= 10) {
        inputTempo.value = tempoSugerido;
      }
    });

    function formatarMinSeg(totalSegundos) {
      const absSeg = Math.max(0, Math.floor(totalSegundos));
      const min = String(Math.floor(absSeg / 60)).padStart(2, '0');
      const seg = String(absSeg % 60).padStart(2, '0');
      return `${min}:${seg}`;
    }

    function escapeHtml(str) {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    }

    function renderizarPainel(data) {
      if (data.agora_hora) {
        relogioEl.textContent = data.agora_hora;
      }

      const sessoes = data.sessoes || [];
      if (sessoes.length === 0) {
        painelEl.innerHTML = '<p class="vazio">Nenhuma pessoa na área de brincadeira no momento. Registre uma entrada acima.</p>';
        return;
      }

      let dispararAlertaNovo = false;

      painelEl.innerHTML = sessoes.map((s) => {
        let classeEstado = 'estado-ok';
        let badgeTexto = 'Em tempo';

        if (s.esgotado) {
          classeEstado = 'estado-esgotado';
          badgeTexto = 'TEMPO ESGOTADO!';
          if (!jaAlertados.has(s.id)) {
            jaAlertados.add(s.id);
            dispararAlertaNovo = true;
          }
        } else if (s.encerrado) {
          classeEstado = 'estado-encerrado';
          badgeTexto = 'Saída registrada';
        } else if (s.restante_seg <= 60) {
          classeEstado = 'estado-alerta';
          badgeTexto = 'Quase acabando';
        }

        const restanteLabel = s.encerrado
          ? '00:00'
          : (s.esgotado ? `Excedido em +${formatarMinSeg(Math.abs(s.restante_seg))}` : formatarMinSeg(s.restante_seg));

        return `
          <article class="pessoa-card ${classeEstado}">
            <div class="pessoa-topo">
              <div>
                <span class="badge">${badgeTexto}</span>
                <h3 class="pessoa-nome">${escapeHtml(s.nome)}</h3>
                <p class="pessoa-atracao">${escapeHtml(s.atracao)} • Limite: ${s.duracao_min} min</p>
              </div>
            </div>

            <div class="metricas">
              <div>
                <span>Entrada</span>
                <strong>${escapeHtml(s.entrada_hora)}</strong>
              </div>
              <div>
                <span>Tempo no local</span>
                <strong>${formatarMinSeg(s.permanencia_seg)}</strong>
              </div>
              <div>
                <span>Restante</span>
                <strong>${restanteLabel}</strong>
              </div>
            </div>

            <div class="pessoa-acoes">
              ${!s.encerrado ? `
                <form method="POST" action="index.php">
                  <input type="hidden" name="acao" value="encerrar" />
                  <input type="hidden" name="id" value="${s.id}" />
                  <button type="submit" class="btn btn-encerrar">Registrar Saída</button>
                </form>
              ` : `<span class="hora-saida">Saída: ${escapeHtml(s.saida_hora || '--:--:--')}</span>`}

              <form method="POST" action="index.php">
                <input type="hidden" name="acao" value="remover" />
                <input type="hidden" name="id" value="${s.id}" />
                <button type="submit" class="btn-icone" title="Excluir registro">✕</button>
              </form>
            </div>
          </article>
        `;
      }).join('');

      if (dispararAlertaNovo) {
        tocarBeepAlerta();
      }
    }

    async function atualizarStatus() {
      try {
        const res = await fetch('index.php?api=status&_=' + Date.now(), { cache: 'no-store' });
        if (!res.ok) return;
        const data = await res.json();
        renderizarPainel(data);
      } catch (e) {
        console.error('Erro ao atualizar painel:', e);
      }
    }

    atualizarStatus();
    setInterval(atualizarStatus, 1000);
  </script>
</body>
</html>
