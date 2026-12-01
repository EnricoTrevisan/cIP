<?php
/**
 * Bot de moderação do Sherbot Holmes.
 * Analisa cada mensagem, pontua o risco e, se passar do limiar, abre um alerta
 * na fila do painel administrativo. O bot NÃO bane, NÃO apaga e NÃO aciona a
 * polícia: quem decide são os administradores.
 */
final class DetectorSuspeito
{
    public const LIMIAR = 40;

    /** [categoria, regex (texto normalizado), peso, descrição] */
    private const REGRAS = [
        // Aliciamento / abuso
        ['aliciamento', '/\b(nao|n) (conta|fala|diz|contar|falar|dizer) (pra|para) (ninguem|seus pais|sua mae|seu pai|os seus pais)\b/', 60, 'Pede segredo / que não conte aos pais'],
        ['aliciamento', '/\b(e|eh) (um )?(nosso )?segredo\b|\bsegredinho\b|\bso (entre )?(nos|a gente)\b/', 45, 'Propõe manter segredo'],
        ['aliciamento', '/\bquantos anos (voce|vc|tu) tem\b|\bque idade (voce|vc|tu) tem\b/', 20, 'Pergunta a idade'],
        ['aliciamento', '/\b(manda|envia|mande|envie|me manda|me envia|passa)\b.{0,25}\b(foto|fotos|video|videos|nude|nudes|pelada|pelado|sem roupa)\b/', 55, 'Pede fotos/vídeos íntimos'],
        ['aliciamento', '/\bnudes?\b|\bsexting\b|\bfoto (pelada|pelado)\b/', 50, 'Menciona nudes/sexting'],
        ['aliciamento', '/\b(tira|tirar) a roupa\b|\bmostra (o|a|seu|sua) (corpo|peito|bunda)\b/', 65, 'Pede exposição do corpo'],
        ['aliciamento', '/\b(voce|vc) (e|eh) (muito )?(madura|maduro)\b|\bmadura pra (sua )?idade\b|\bnao (e|eh) como as outras\b/', 40, 'Adulação típica de aliciamento'],
        ['aliciamento', '/\b(presente|dinheiro|pix|robux|vbucks|skin|credito)\b.{0,30}\b(se voce|se vc|em troca|troca de)\b/', 50, 'Oferece algo em troca'],
        ['aliciamento', '/\b(vamos|vem|bora|quero) (conversar|falar|continuar) (no|pelo|em|por) (whatsapp|zap|telegram|privado|snap|snapchat|discord|instagram|insta)\b/', 30, 'Tenta levar a conversa para outra plataforma'],
        ['conteudo_sexual', '/\b(gostosa|gostoso|delicia|tesao)\b/', 25, 'Linguagem sexualizada'],

        // Encontro presencial / localização
        ['encontro_presencial', '/\b(vamos|quero|bora) (se |nos )?(encontrar|ver|sair|marcar)\b|\bme encontra\b|\bte busco\b|\bte pego (na|em)\b/', 35, 'Quer marcar encontro presencial'],
        ['encontro_presencial', '/\b(onde|qual) (voce|vc|tu) (mora|fica|estuda)\b|\bqual (seu|teu|o seu) (endereco|bairro|escola|colegio)\b|\bme (passa|manda|diz) (seu|o seu) endereco\b/', 40, 'Pergunta onde mora/estuda'],
        ['encontro_presencial', '/\b(estamos|ta|esta) sozinh[oa]\b|\bseus pais (estao|estao) (em casa|fora)\b|\bsozinh[oa] em casa\b/', 40, 'Pergunta se está sozinho(a)'],

        // Ameaças / extorsão
        ['ameaca', '/\b(vou|vamos) (te )?(matar|machucar|bater em voce|esfaquear|acabar com voce)\b|\bvou te pegar\b/', 80, 'Ameaça de violência'],
        ['ameaca', '/\bsei onde (voce|vc|tu) (mora|estuda|trabalha)\b/', 80, 'Ameaça velada (sabe onde mora)'],
        ['extorsao', '/\b(vou|vou te) (espalhar|vazar|postar|divulgar|mostrar)\b.{0,40}\b(foto|fotos|video|videos|nude|nudes|conversa|prints?)\b/', 85, 'Ameaça de vazar fotos/conversas (sextorsão)'],
        ['extorsao', '/\b(se nao|ou) (voce )?(me )?(mandar|enviar|pagar|depositar|fizer)\b/', 45, 'Chantagem'],

        // Golpes / dados sensíveis
        ['golpe', '/\b(deposita|deposite|transfere|transfira|faz um pix|manda um pix|me passa (o )?pix|faz o pix)\b/', 40, 'Pede dinheiro/Pix'],
        ['golpe', '/\b(manda|passa|envia|me diz|me fala)\b.{0,30}\b(cpf|cvv|cartao|senha|codigo (de|do) (verificacao|sms|whatsapp))\b|\b(cpf|cvv|cartao|senha)\b.{0,30}\b(manda|passa|envia)\b/', 55, 'Pede dados pessoais/financeiros'],

        // Risco à vida da própria pessoa
        ['risco_vida', '/\b(vou|quero|queria|penso em) (me )?(matar|suicidar)\b|\bnao quero mais viver\b|\bquero morrer\b|\bacabar com (a )?minha vida\b/', 70, 'Fala em tirar a própria vida'],
    ];

    /** Regras sobre o texto ORIGINAL (números/URLs) */
    private const REGRAS_BRUTAS = [
        ['golpe', '/\b(bit\.ly|tinyurl\.com|cutt\.ly|t\.co|encurtador\.com\.br)\/\S+/i', 30, 'Link encurtado'],
        ['dados_pessoais', '/\(?\b\d{2}\)?[\s.-]?9?\d{4}[\s.-]?\d{4}\b/', 25, 'Compartilha número de telefone'],
        ['dados_pessoais', '/\b\d{3}\.?\d{3}\.?\d{3}-?\d{2}\b/', 35, 'Compartilha CPF'],
    ];

    private const ACENTOS = [
        'á'=>'a','à'=>'a','â'=>'a','ã'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e',
        'í'=>'i','ì'=>'i','î'=>'i','ï'=>'i','ó'=>'o','ò'=>'o','ô'=>'o','õ'=>'o','ö'=>'o',
        'ú'=>'u','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','ñ'=>'n',
    ];

    public static function normalizar(string $t): string
    {
        $t = mb_strtolower($t, 'UTF-8');
        $t = strtr($t, self::ACENTOS);
        $t = strtr($t, ['@'=>'a','$'=>'s','0'=>'o','1'=>'i','3'=>'e','4'=>'a','5'=>'s','7'=>'t']);
        $t = preg_replace('/(?<=[a-z])[.\-_*](?=[a-z])/', '', $t);   // n.u.d.e.s -> nudes
        $t = preg_replace('/(.)\1{2,}/u', '$1', $t);                   // nuuudes -> nudes
        $t = preg_replace('/[^a-z\s]/u', ' ', $t);
        return trim(preg_replace('/\s+/', ' ', $t));
    }

    /**
     * @return array{pontuacao:int,categoria:?string,gatilhos:array<int,string>}
     */
    public static function analisar(string $texto): array
    {
        $norm = self::normalizar($texto);
        $acertos = [];

        foreach (self::REGRAS as [$cat, $re, $peso, $desc]) {
            if (preg_match($re, $norm)) {
                $acertos[] = [$cat, $peso, $desc];
            }
        }
        foreach (self::REGRAS_BRUTAS as [$cat, $re, $peso, $desc]) {
            if (preg_match($re, $texto)) {
                $acertos[] = [$cat, $peso, $desc];
            }
        }
        if (!$acertos) {
            return ['pontuacao' => 0, 'categoria' => null, 'gatilhos' => []];
        }

        usort($acertos, fn($a, $b) => $b[1] <=> $a[1]);
        $score = $acertos[0][1];
        foreach (array_slice($acertos, 1) as $a) {
            $score += (int) round($a[1] * 0.5);
        }
        return [
            'pontuacao' => min(100, $score),
            'categoria' => $acertos[0][0],
            'gatilhos'  => array_values(array_unique(array_column($acertos, 2))),
        ];
    }

    private static function idade(?string $nasc): ?int
    {
        if (!$nasc) { return null; }
        try {
            return (new DateTime($nasc))->diff(new DateTime('today'))->y;
        } catch (Exception $e) {
            return null;
        }
    }

    /**
     * Salva a análise da mensagem e abre alerta se necessário.
     * Considera o histórico das últimas 24h entre o mesmo par (aliciamento gradual)
     * e se um adulto escreve para um possível menor de idade.
     * Retorna o id do alerta criado ou null.
     */
    public static function processarMensagem(PDO $pdo, int $idMensagem, int $idRemetente, int $idDestinatario, string $texto): ?int
    {
        $r = self::analisar($texto);
        $score = $r['pontuacao'];

        // Histórico recente do mesmo remetente para o mesmo destinatário
        $st = $pdo->prepare("SELECT COALESCE(SUM(pontuacao),0) FROM mensagens
                             WHERE id_remetente = :r AND id_destinatario = :d
                               AND id_mensagem <> :m AND criada_em >= (NOW() - INTERVAL 24 HOUR)");
        $st->execute([':r' => $idRemetente, ':d' => $idDestinatario, ':m' => $idMensagem]);
        $anterior = (int) $st->fetchColumn();
        if ($score > 0 && $anterior > 0) {
            $score += min(30, (int) round($anterior * 0.5));
            $r['gatilhos'][] = 'Padrão repetido nas últimas 24h';
        }

        // Adulto -> possível menor
        $st = $pdo->prepare("SELECT id_usuarios, data_nascimento FROM usuarios WHERE id_usuarios IN (:a, :b)");
        $st->execute([':a' => $idRemetente, ':b' => $idDestinatario]);
        $nasc = [];
        foreach ($st->fetchAll() as $u) { $nasc[(int) $u['id_usuarios']] = self::idade($u['data_nascimento'] ?? null); }
        $idR = $nasc[$idRemetente] ?? null;
        $idD = $nasc[$idDestinatario] ?? null;
        $possivelMenor = ($idD !== null && $idD < 18) ? 1 : 0;
        if ($score > 0 && $possivelMenor && $idR !== null && $idR >= 18) {
            $score += 25;
            $r['gatilhos'][] = 'Adulto escrevendo para possível menor de idade';
        }
        $score = min(100, $score);

        $pdo->prepare("UPDATE mensagens SET pontuacao = :p WHERE id_mensagem = :m")
            ->execute([':p' => $score, ':m' => $idMensagem]);

        if ($score < self::LIMIAR) {
            return null;
        }

        $cat = $r['categoria'] ?? 'suspeita';
        $prioridade = 'media';
        if ($score >= 65) { $prioridade = 'alta'; }
        if ($score >= 85 || ($possivelMenor && in_array($cat, ['aliciamento','extorsao','encontro_presencial'], true) && $score >= 65)
            || $cat === 'risco_vida') {
            $prioridade = 'critica';
        }

        $ins = $pdo->prepare("INSERT INTO alertas_moderacao
            (id_mensagem, id_remetente, id_destinatario, origem, categoria, pontuacao, prioridade, gatilhos, trecho, possivel_menor)
            VALUES (:m, :r, :d, 'bot', :c, :p, :pr, :g, :t, :pm)");
        $ins->execute([
            ':m' => $idMensagem, ':r' => $idRemetente, ':d' => $idDestinatario, ':c' => $cat,
            ':p' => $score, ':pr' => $prioridade, ':g' => implode(' | ', $r['gatilhos']),
            ':t' => mb_substr($texto, 0, 500), ':pm' => $possivelMenor,
        ]);
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare("INSERT INTO alerta_historico (id_alerta, acao, detalhe) VALUES (:a, 'criado_pelo_bot', :d)")
            ->execute([':a' => $id, ':d' => "Pontuação $score ($cat)"]);
        return $id;
    }
}
