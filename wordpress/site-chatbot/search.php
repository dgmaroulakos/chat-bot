<?php
defined('ABSPATH') || exit;

function usc_greeklish_key($word) {
    return strtr($word, [
        'αι' => 'e', 'ει' => 'i', 'οι' => 'i', 'ου' => 'ou', 'υι' => 'i',
        'αυ' => 'av', 'ευ' => 'ev', 'μπ' => 'b', 'ντ' => 'd', 'γγ' => 'gg',
        'α' => 'a', 'β' => 'v', 'γ' => 'g', 'δ' => 'd', 'ε' => 'e', 'ζ' => 'z',
        'η' => 'i', 'θ' => 'th', 'ι' => 'i', 'κ' => 'k', 'λ' => 'l', 'μ' => 'm',
        'ν' => 'n', 'ξ' => 'ks', 'ο' => 'o', 'π' => 'p', 'ρ' => 'r', 'σ' => 's',
        'τ' => 't', 'υ' => 'i', 'φ' => 'f', 'χ' => 'x', 'ψ' => 'ps', 'ω' => 'o',
    ]);
}

function usc_query_variants($word) {
    $variants = ['word' => $word, 'keyboard' => '', 'greeklish' => []];
    if (!preg_match('/^[a-z0-9]{3,}$/D', $word) || !preg_match('/[a-z]/', $word)) {
        return $variants;
    }

    $greeklish = strtr($word, [
        'ai' => 'e', 'ei' => 'i', 'oi' => 'i', 'yi' => 'i',
        'au' => 'av', 'eu' => 'ev',
        'mp' => 'b', 'nt' => 'd', 'ng' => 'gg', 'ph' => 'f', 'ch' => 'x',
        'y' => 'i', 'w' => 'o', '8' => 'th', '3' => 'ks',
    ]);

    // In Greeklish, standalone h can represent eta or chi, and x can represent chi or xi.
    $variants['greeklish'] = array_values(array_unique([
        $greeklish,
        preg_replace('/(?<!t)h/', 'i', $greeklish),
        preg_replace('/(?<!t)h/', 'x', $greeklish),
        str_replace('x', 'ks', $greeklish),
        strtr($greeklish, ['af' => 'av', 'ef' => 'ev']),
    ]));

    if (preg_match('/^[a-z]{4,}$/D', $word)) {
        $variants['keyboard'] = strtr($word, [
            'a' => 'α', 'b' => 'β', 'c' => 'ψ', 'd' => 'δ', 'e' => 'ε', 'f' => 'φ',
            'g' => 'γ', 'h' => 'η', 'i' => 'ι', 'j' => 'ξ', 'k' => 'κ', 'l' => 'λ',
            'm' => 'μ', 'n' => 'ν', 'o' => 'ο', 'p' => 'π', 'r' => 'ρ', 's' => 'σ',
            't' => 'τ', 'u' => 'θ', 'v' => 'ω', 'w' => 'σ', 'x' => 'χ', 'y' => 'υ', 'z' => 'ζ',
        ]);
    }

    return $variants;
}

function usc_match_score($query, $terms, $use_greeklish) {
    $exact = array_fill_keys($terms, true);
    $transliterated = [];
    if ($use_greeklish) {
        foreach ($terms as $term) {
            if (preg_match('/[\p{Greek}]/u', $term)) {
                $transliterated[usc_greeklish_key($term)] = true;
            }
        }
    }

    $score = 0;
    foreach ($query as $variants) {
        if (isset($exact[$variants['word']])) {
            $score += 4;
        } elseif (isset($exact[$variants['keyboard']])) {
            $score += 3;
        } else {
            foreach ($variants['greeklish'] as $variant) {
                if (isset($transliterated[$variant])) {
                    $score += 2;
                    break;
                }
            }
        }
    }

    return $score;
}
