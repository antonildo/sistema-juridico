<?php

/**
 * Retorna nome normalizado de andamento por movimento.
 * Placeholder de stub: substitua pela integração real com o banco.
 */
function jb_nome_andamento_por_mov(?PDO $pdo, int $casoId, string $movId): ?string
{
    return null;
}

/**
 * Heurística simples para detectar nomes "feios" ou genéricos.
 */
function nome_parece_feio(string $nome): bool
{
    $nome = trim($nome);
    if ($nome === '' || strlen($nome) < 3) {
        return true;
    }

    $padroes = [
        '/^documento$/i',
        '/^doc$/i',
        '/^arquivo$/i',
        '/^anexo$/i',
    ];

    foreach ($padroes as $padrao) {
        if (preg_match($padrao, $nome)) {
            return true;
        }
    }

    return false;
}

/**
 * Monta nome amigável com MODELO 1 + prefixo + data:
 *
 * "Mov. {mov_id} - {nome do movimento} - ({data})"
 *
 * Regras:
 * 1) Se houver caso_id e mov_id, tenta buscar desc_norm (tabela andamentos)
 * 2) Se desc_norm não existir, usa pje_tipo_movimento + teor/descricao
 * 3) Sempre inclui a data do anexo, quando informada (YYYY-MM-DD)
 * 4) Se não houver mov_id → usa nomePost/título/arquivo/basename
 * 5) Se o resultado for feio → cai para "Documento"
 */
function escolher_nome_amigavel(
    ?PDO $pdo,
    int $casoId,
    ?string $nomePost,
    ?string $tituloPost,
    ?string $nomeArquivoPost,
    ?string $url,
    ?string $movimentoId,
    ?string $dataAnexo = null
): string {
    $nomePost      = trim((string)$nomePost);
    $tituloPost    = trim((string)$tituloPost);
    $nomeArquivo   = trim((string)$nomeArquivoPost);
    $movId         = trim((string)$movimentoId);
    $url           = trim((string)$url);
    $dataAnexo     = trim((string)$dataAnexo);

    // ---- converte data para formato dd/mm/yyyy ----
    $dataFormatada = '';
    if ($dataAnexo !== '') {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataAnexo)) {
            $p = explode('-', $dataAnexo);
            $dataFormatada = "{$p[2]}/{$p[1]}/{$p[0]}";
        }
        elseif (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dataAnexo, $m)) {
            $dataFormatada = "{$m[1]}/{$m[2]}/{$m[3]}";
        }
    }

    // ---- 1) Se temos caso e mov, buscar desc_norm ----
    if ($pdo instanceof PDO && $casoId > 0 && $movId !== '') {
        $nomeMov = jb_nome_andamento_por_mov($pdo, $casoId, $movId);

        if ($nomeMov !== null && $nomeMov !== '') {
            // MODELO 1 → Mov. {movId} - {nomeMov} - (data)
            $nomeFinal = $dataFormatada
                ? "Mov. {$movId} - {$nomeMov} - ({$dataFormatada})"
                : "Mov. {$movId} - {$nomeMov}";
            return $nomeFinal;
        }
    }

    // ---- 2) Nome base sem movimento ----
    $baseNome = $tituloPost !== '' ? $tituloPost
              : ($nomePost !== '' ? $nomePost : $nomeArquivo);

    if ($baseNome === '' && $url !== '') {
        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $baseNome = ($tmp = basename($path)) !== '' ? $tmp : 'Documento';
    }

    // ---- 3) Garantia final: se nome feio → "Documento" ----
    if ($baseNome === '' || nome_parece_feio($baseNome)) {
        return 'Documento';
    }

    return $baseNome;
}

// Exemplo de uso com dados vindos de POST.
$pdo          = null; // Substituir pela conexão real, quando aplicável.
$casoId       = (int)($_POST['caso_id'] ?? 0);
$nomePost     = $_POST['nome'] ?? null;
$tituloPost   = $_POST['titulo'] ?? null;
$nomeArqPost  = $_POST['nome_arquivo'] ?? null;
$url          = $_POST['url'] ?? null;
$movimentoId  = $_POST['movimento_id'] ?? null;
$dataAnexo    = $_POST['data_anexo'] ?? null;

$nomeOriginal = escolher_nome_amigavel(
    $pdo,
    $casoId,
    $nomePost,
    $tituloPost,
    $nomeArqPost,
    $url,
    $movimentoId,
    $dataAnexo
);

echo $nomeOriginal;

