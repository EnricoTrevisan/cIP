<?php
/**
 * Gera "prints" (imagens PNG) da conversa usando a extensão GD do PHP.
 * Não depende de navegador: o bot consegue gerar a prova sozinho, no momento do alerta.
 * Requer: extension=gd no php.ini (já vem ativada na maioria dos XAMPP).
 */
final class ImagemProva
{
    private const LARGURA = 1000;
    private const FONTE   = __DIR__ . '/fontes/DejaVuSans.ttf';
    private const NEGRITO = __DIR__ . '/fontes/DejaVuSans-Bold.ttf';

    public static function disponivel(): bool
    {
        return function_exists('imagettftext') && is_file(self::FONTE) && is_file(self::NEGRITO);
    }

    /**
     * Gera os prints de um dossiê e grava em $dir/dossie_ID/.
     * @param array $conversa lista de ['id','autor'(suspeito|vitima),'nome','texto','hora','pontuacao','ip']
     * @param array $ctx      ['id_dossie','nome_suspeito','nome_vitima','categoria','hash','limiar']
     * @return array<int,array{arquivo:string,legenda:string,id_mensagem:?int,sha256:string}>
     */
    public static function gerarProvas(array $conversa, array $ctx, string $dir): array
    {
        if (!self::disponivel() || !$conversa) { return []; }
        $sub = 'dossie_' . (int) $ctx['id_dossie'];
        $pasta = rtrim($dir, '/\\') . '/' . $sub;
        if (!is_dir($pasta)) { mkdir($pasta, 0775, true); }

        $saida = [];
        $n = 0;
        $gravar = function (string $png, string $slug, string $legenda, ?int $idMsg) use (&$saida, &$n, $pasta, $sub) {
            $n++;
            $arq = sprintf('%02d_%s.png', $n, $slug);
            file_put_contents($pasta . '/' . $arq, $png);
            $saida[] = ['arquivo' => $sub . '/' . $arq, 'legenda' => $legenda, 'id_mensagem' => $idMsg, 'sha256' => hash('sha256', $png)];
        };

        // 1) Conversa completa, em páginas de 8 mensagens
        $paginas = array_chunk($conversa, 8);
        foreach ($paginas as $i => $bloco) {
            $rot = count($paginas) > 1 ? sprintf(' (parte %d/%d)', $i + 1, count($paginas)) : '';
            $png = self::renderizar($bloco, $ctx, 'Registro da conversa' . $rot);
            $gravar($png, 'conversa_p' . ($i + 1), 'Conversa completa' . $rot, null);
        }

        // 2) Um print por mensagem sinalizada (com 2 mensagens de contexto), máx. 6
        $limiar = (int) ($ctx['limiar'] ?? 40);
        $flag = [];
        foreach ($conversa as $idx => $m) {
            if ($m['autor'] === 'suspeito' && (int) $m['pontuacao'] >= $limiar) { $flag[$idx] = (int) $m['pontuacao']; }
        }
        arsort($flag);
        $flag = array_slice($flag, 0, 6, true);
        ksort($flag);
        foreach ($flag as $idx => $pont) {
            $bloco = array_slice($conversa, max(0, $idx - 2), min($idx, 2) + 1);
            $png = self::renderizar($bloco, $ctx, 'Mensagem sinalizada pelo bot (risco ' . $pont . ')');
            $gravar($png, 'sinalizada_msg' . $conversa[$idx]['id'], 'Mensagem sinalizada — risco ' . $pont . ' — ' . $conversa[$idx]['hora'], (int) $conversa[$idx]['id']);
        }
        return $saida;
    }

    /** Desenha uma tela de chat (visual do próprio Sherbot) e devolve o PNG em string. */
    public static function renderizar(array $msgs, array $ctx, string $subtitulo): string
    {
        $W = self::LARGURA;
        $tam = 13; $tamPeq = 9.5; $maxBolha = 600; $padX = 20; $padY = 14;
        $limiar = (int) ($ctx['limiar'] ?? 40);

        // ---- 1ª passada: medir ----
        $itens = []; $alturaCorpo = 30;
        foreach ($msgs as $m) {
            $linhas = self::quebrar((string) $m['texto'], $tam, $maxBolha - 2 * $padX);
            $maxLin = 0;
            foreach ($linhas as $l) { $maxLin = max($maxLin, self::largura($l, $tam)); }
            $hBolha = count($linhas) * 26 + 2 * $padY - 6;
            $sinal = $m['autor'] === 'suspeito' && (int) $m['pontuacao'] >= $limiar;
            $legenda = self::legenda($m);
            $h = $hBolha + 22 + ($sinal ? 24 : 0);
            $itens[] = compact('m', 'linhas', 'maxLin', 'hBolha', 'sinal', 'legenda', 'h');
            $alturaCorpo += $h + 14;
        }
        $rodape = [
            'Captura automática gerada pelo bot Sherbot Holmes — dossiê #' . (int) $ctx['id_dossie'] . ' — categoria: ' . ($ctx['categoria'] ?? ''),
            'Gerada em ' . date('d/m/Y H:i:s') . ' (horário do servidor) — SHA-256 do registro integral da conversa:',
            (string) ($ctx['hash'] ?? ''),
        ];
        $hCab = 96; $hRod = 92; $H = $hCab + $alturaCorpo + $hRod;

        $im = imagecreatetruecolor($W, $H);
        imagesavealpha($im, false);
        $c = [
            'fundo' => imagecolorallocate($im, 242, 240, 240), 'cab' => imagecolorallocate($im, 122, 88, 59),
            'cabEsc' => imagecolorallocate($im, 93, 63, 40), 'branco' => imagecolorallocate($im, 255, 255, 255),
            'rec' => imagecolorallocate($im, 216, 216, 216), 'env' => imagecolorallocate($im, 136, 136, 136),
            'txt' => imagecolorallocate($im, 51, 51, 51), 'cinza' => imagecolorallocate($im, 110, 110, 110),
            'verm' => imagecolorallocate($im, 220, 38, 38), 'vermClaro' => imagecolorallocate($im, 254, 226, 226),
            'rod' => imagecolorallocate($im, 17, 24, 39), 'rodTxt' => imagecolorallocate($im, 209, 213, 219),
        ];
        imagefilledrectangle($im, 0, 0, $W, $H, $c['fundo']);

        // ---- cabeçalho (igual ao do chat) ----
        imagefilledrectangle($im, 0, 0, $W, $hCab, $c['cab']);
        imagefilledellipse($im, 62, 48, 56, 56, $c['branco']);
        imagefilledellipse($im, 62, 48, 50, 50, $c['cabEsc']);
        imagettftext($im, 16, 0, 52, 56, $c['branco'], self::NEGRITO, mb_strtoupper(mb_substr((string) $ctx['nome_suspeito'], 0, 1)));
        imagettftext($im, 19, 0, 104, 44, $c['branco'], self::FONTE, (string) $ctx['nome_suspeito']);
        imagettftext($im, 10.5, 0, 104, 72, $c['branco'], self::FONTE, 'Conversa com ' . $ctx['nome_vitima'] . '  |  ' . $subtitulo);

        // ---- mensagens ----
        $y = $hCab + 30;
        foreach ($itens as $it) {
            $m = $it['m']; $susp = $m['autor'] === 'suspeito';
            $larg = $it['maxLin'] + 2 * $padX;
            $x1 = $susp ? 30 : $W - 30 - $larg;
            if ($it['sinal']) {
                imagettftext($im, $tamPeq + 0.5, 0, $x1, $y + 14, $c['verm'], self::NEGRITO,
                    'RISCO ' . (int) $m['pontuacao'] . '  -  sinalizada pelo bot');
                $y += 24;
            }
            if ($it['sinal']) { self::rrect($im, $x1 - 3, $y - 3, $x1 + $larg + 3, $y + $it['hBolha'] + 3, 15, $c['verm']); }
            self::rrect($im, $x1, $y, $x1 + $larg, $y + $it['hBolha'], 12, $susp ? $c['rec'] : $c['env']);
            $ty = $y + $padY + 16;
            foreach ($it['linhas'] as $l) {
                imagettftext($im, $tam, 0, $x1 + $padX, $ty, $susp ? $c['txt'] : $c['branco'], self::FONTE, $l);
                $ty += 26;
            }
            $yl = $y + $it['hBolha'] + 17;
            imagettftext($im, $tamPeq, 0, $x1 + 4, $yl, $c['cinza'], self::FONTE, $it['legenda']);
            $y += $it['hBolha'] + 22 + 14;
        }

        // ---- rodapé de autenticidade ----
        imagefilledrectangle($im, 0, $H - $hRod, $W, $H, $c['rod']);
        imagettftext($im, 9.5, 0, 24, $H - $hRod + 28, $c['branco'], self::NEGRITO, $rodape[0]);
        imagettftext($im, 9, 0, 24, $H - $hRod + 52, $c['rodTxt'], self::FONTE, $rodape[1]);
        imagettftext($im, 8.5, 0, 24, $H - $hRod + 74, $c['rodTxt'], self::FONTE, $rodape[2]);

        ob_start();
        imagepng($im, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($im);
        return $png;
    }

    private static function legenda(array $m): string
    {
        $p = [$m['nome'] ?? '', $m['hora'] ?? ''];
        if (!empty($m['ip'])) { $p[] = 'IP ' . $m['ip']; }
        return implode('  |  ', array_filter($p));
    }

    private static function largura(string $t, float $tam): int
    {
        $b = imagettfbbox($tam, 0, self::FONTE, $t);
        return (int) abs($b[2] - $b[0]);
    }

    /** Quebra de linha por largura em pixels (palavras muito longas são cortadas). */
    private static function quebrar(string $texto, float $tam, int $max): array
    {
        $out = [];
        foreach (preg_split('/\R/u', $texto) as $par) {
            $atual = '';
            foreach (preg_split('/\s+/u', trim($par)) as $p) {
                while (self::largura($p, $tam) > $max) {
                    $corte = mb_strlen($p);
                    while ($corte > 1 && self::largura(mb_substr($p, 0, $corte), $tam) > $max) { $corte--; }
                    if ($atual !== '') { $out[] = $atual; $atual = ''; }
                    $out[] = mb_substr($p, 0, $corte);
                    $p = mb_substr($p, $corte);
                }
                $teste = $atual === '' ? $p : $atual . ' ' . $p;
                if ($atual !== '' && self::largura($teste, $tam) > $max) { $out[] = $atual; $atual = $p; }
                else { $atual = $teste; }
            }
            $out[] = $atual;
        }
        return $out ?: [''];
    }

    private static function rrect($im, int $x1, int $y1, int $x2, int $y2, int $r, int $cor): void
    {
        imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $cor);
        imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $cor);
        imagefilledellipse($im, $x1 + $r, $y1 + $r, 2 * $r, 2 * $r, $cor);
        imagefilledellipse($im, $x2 - $r, $y1 + $r, 2 * $r, 2 * $r, $cor);
        imagefilledellipse($im, $x1 + $r, $y2 - $r, 2 * $r, 2 * $r, $cor);
        imagefilledellipse($im, $x2 - $r, $y2 - $r, 2 * $r, 2 * $r, $cor);
    }
}
