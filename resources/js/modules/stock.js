import axios from 'axios';

export function stockAlertes() {
    return {
        alertes: [],
        nb:      0,
        ouvert:  false,

        async charger() {
            try {
                const res  = await axios.get('/api/ajax/stock/alertes');
                this.alertes = res.data;
                this.nb      = res.data.length;
            } catch (e) {
                // silencieux si non connecté
            }
        },
    };
}
