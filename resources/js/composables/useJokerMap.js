import { ref, watch } from 'vue';

/**
 * Gerencia o estado do Coringa por rodada.
 * Garante que apenas um card por rodada tenha o Coringa ativo.
 *
 * @param {import('vue').Ref | () => Array} fixturesSource - ref ou getter retornando a lista de fixtures
 */
export function useJokerMap(fixturesSource) {
    const jokerRoundMap = ref({});

    // Reconstrói o mapa sempre que a lista de fixtures mudar (ex: troca de rodada)
    watch(fixturesSource, (fixtures) => {
        const map = {};
        for (const f of fixtures) {
            if (f.guess?.is_joker) map[f.round] = f.id;
        }
        jokerRoundMap.value = map;
    }, { immediate: true });

    function onJokerChanged({ fixtureId, round, isJoker, clearedFixtureId }) {
        const updated = { ...jokerRoundMap.value };
        if (isJoker) {
            updated[round] = fixtureId;
        } else if (updated[round] === fixtureId) {
            delete updated[round];
        }
        if (!isJoker && clearedFixtureId) {
            delete updated[round];
        }
        jokerRoundMap.value = updated;
    }

    function isJokerActiveFor(fixture) {
        return jokerRoundMap.value[fixture.round] === fixture.id;
    }

    return { jokerRoundMap, onJokerChanged, isJokerActiveFor };
}
