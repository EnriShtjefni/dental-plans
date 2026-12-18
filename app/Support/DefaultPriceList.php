<?php

namespace App\Support;

/**
 * The starting price list every new clinic gets.
 *
 * Prices are example dental-tourism prices in EUR for Albania (2026).
 * Every clinic can change them on the "Price list" page.
 */
final class DefaultPriceList
{
    /**
     * @return list<array{code: string, category: string, unit: string, visual: string, price: float, name: array<string, string>}>
     */
    public static function items(): array
    {
        return [
            // Diagnostics
            self::item('consultation', 'diagnostics', 'mouth', 'none', 0, [
                'en' => 'Consultation and treatment planning',
                'it' => 'Visita e piano di trattamento',
                'de' => 'Beratung und Behandlungsplanung',
                'fr' => 'Consultation et plan de traitement',
                'sq' => 'Konsultë dhe plan trajtimi',
            ]),
            self::item('opg', 'diagnostics', 'mouth', 'none', 20, [
                'en' => 'Panoramic X-ray (OPG)',
                'it' => 'Radiografia panoramica (OPT)',
                'de' => 'Panoramaröntgen (OPG)',
                'fr' => 'Radiographie panoramique',
                'sq' => 'Radiografi panoramike (OPG)',
            ]),
            self::item('cbct', 'diagnostics', 'mouth', 'none', 70, [
                'en' => '3D CT scan (CBCT)',
                'it' => 'TAC 3D Cone Beam (CBCT)',
                'de' => '3D-Röntgen (DVT)',
                'fr' => 'Scanner 3D (Cone Beam)',
                'sq' => 'Skaner 3D (CBCT)',
            ]),

            // Preventive
            self::item('cleaning', 'preventive', 'mouth', 'cleaning', 40, [
                'en' => 'Professional cleaning (scaling and polishing)',
                'it' => 'Igiene orale professionale (ablazione e lucidatura)',
                'de' => 'Professionelle Zahnreinigung',
                'fr' => 'Détartrage et polissage',
                'sq' => 'Pastrim profesional (heqje gurëzash dhe lustrim)',
            ]),
            self::item('deep_cleaning', 'preventive', 'arch', 'cleaning', 80, [
                'en' => 'Deep cleaning (per jaw)',
                'it' => 'Levigatura radicolare (per arcata)',
                'de' => 'Parodontale Tiefenreinigung (pro Kiefer)',
                'fr' => 'Surfaçage radiculaire (par arcade)',
                'sq' => 'Pastrim i thellë i mishit (për nofull)',
            ]),

            // Fillings
            self::item('filling_small', 'fillings', 'tooth', 'filling', 40, [
                'en' => 'Composite filling (1 surface)',
                'it' => 'Otturazione in composito (1 superficie)',
                'de' => 'Kompositfüllung (1 Fläche)',
                'fr' => 'Obturation composite (1 face)',
                'sq' => 'Mbushje kompozite (1 sipërfaqe)',
            ]),
            self::item('filling_large', 'fillings', 'tooth', 'filling', 55, [
                'en' => 'Composite filling (2–3 surfaces)',
                'it' => 'Otturazione in composito (2–3 superfici)',
                'de' => 'Kompositfüllung (2–3 Flächen)',
                'fr' => 'Obturation composite (2–3 faces)',
                'sq' => 'Mbushje kompozite (2–3 sipërfaqe)',
            ]),
            self::item('inlay', 'fillings', 'tooth', 'inlay', 220, [
                'en' => 'Ceramic inlay / onlay',
                'it' => 'Intarsio in ceramica (inlay/onlay)',
                'de' => 'Keramik-Inlay / Onlay',
                'fr' => 'Inlay / onlay céramique',
                'sq' => 'Inlej / onlej qeramike',
            ]),

            // Root canal treatment
            self::item('root_canal_1', 'endodontics', 'tooth', 'root_canal', 100, [
                'en' => 'Root canal treatment – 1 canal',
                'it' => 'Devitalizzazione – 1 canale',
                'de' => 'Wurzelbehandlung – 1 Kanal',
                'fr' => 'Traitement de canal – 1 canal',
                'sq' => 'Mjekim kanali – 1 kanal',
            ]),
            self::item('root_canal_2', 'endodontics', 'tooth', 'root_canal', 130, [
                'en' => 'Root canal treatment – 2 canals',
                'it' => 'Devitalizzazione – 2 canali',
                'de' => 'Wurzelbehandlung – 2 Kanäle',
                'fr' => 'Traitement de canal – 2 canaux',
                'sq' => 'Mjekim kanali – 2 kanale',
            ]),
            self::item('root_canal_3', 'endodontics', 'tooth', 'root_canal', 170, [
                'en' => 'Root canal treatment – 3+ canals',
                'it' => 'Devitalizzazione – 3 o più canali',
                'de' => 'Wurzelbehandlung – 3+ Kanäle',
                'fr' => 'Traitement de canal – 3 canaux ou plus',
                'sq' => 'Mjekim kanali – 3+ kanale',
            ]),
            self::item('root_canal_retreatment', 'endodontics', 'tooth', 'root_canal', 180, [
                'en' => 'Root canal re-treatment',
                'it' => 'Ritrattamento canalare',
                'de' => 'Revision der Wurzelbehandlung',
                'fr' => 'Retraitement canalaire',
                'sq' => 'Rimjekim kanali',
            ]),
            self::item('post', 'endodontics', 'tooth', 'post', 70, [
                'en' => 'Fibre post and core build-up',
                'it' => 'Perno in fibra e ricostruzione',
                'de' => 'Glasfaserstift und Aufbau',
                'fr' => 'Tenon fibré et reconstitution',
                'sq' => 'Kunj fibre dhe rindërtim',
            ]),

            // Surgery
            self::item('extraction', 'surgery', 'tooth', 'extraction', 35, [
                'en' => 'Tooth extraction',
                'it' => 'Estrazione dentale',
                'de' => 'Zahnentfernung',
                'fr' => 'Extraction dentaire',
                'sq' => 'Heqje dhëmbi',
            ]),
            self::item('surgical_extraction', 'surgery', 'tooth', 'extraction', 90, [
                'en' => 'Surgical extraction / wisdom tooth',
                'it' => 'Estrazione chirurgica / dente del giudizio',
                'de' => 'Operative Zahnentfernung / Weisheitszahn',
                'fr' => 'Extraction chirurgicale / dent de sagesse',
                'sq' => 'Heqje kirurgjikale / dhëmb i pjekurisë',
            ]),
            self::item('sinus_lift', 'surgery', 'area', 'sinus_lift', 450, [
                'en' => 'Sinus lift (per side)',
                'it' => 'Rialzo del seno mascellare (per lato)',
                'de' => 'Sinuslift (pro Seite)',
                'fr' => 'Sinus lift (par côté)',
                'sq' => 'Ngritje sinusi – sinus lift (për anë)',
            ]),
            self::item('bone_graft', 'surgery', 'area', 'bone_graft', 250, [
                'en' => 'Bone graft (per area)',
                'it' => 'Innesto osseo (per zona)',
                'de' => 'Knochenaufbau (pro Bereich)',
                'fr' => 'Greffe osseuse (par zone)',
                'sq' => 'Shtim kocke (për zonë)',
            ]),

            // Implants
            self::item('implant_standard', 'implants', 'tooth', 'implant', 450, [
                'en' => 'Dental implant – Osstem (Korea)',
                'it' => 'Impianto dentale – Osstem (Corea)',
                'de' => 'Zahnimplantat – Osstem (Korea)',
                'fr' => 'Implant dentaire – Osstem (Corée)',
                'sq' => 'Implant dentar – Osstem (Kore)',
            ]),
            self::item('implant_premium', 'implants', 'tooth', 'implant', 850, [
                'en' => 'Premium implant – Straumann / Nobel Biocare',
                'it' => 'Impianto premium – Straumann / Nobel Biocare',
                'de' => 'Premium-Implantat – Straumann / Nobel Biocare',
                'fr' => 'Implant premium – Straumann / Nobel Biocare',
                'sq' => 'Implant premium – Straumann / Nobel Biocare',
            ]),
            self::item('abutment', 'implants', 'tooth', 'abutment', 100, [
                'en' => 'Implant abutment (titanium)',
                'it' => 'Abutment implantare in titanio',
                'de' => 'Implantat-Abutment (Titan)',
                'fr' => 'Pilier implantaire en titane',
                'sq' => 'Abutment implanti (titan)',
            ]),
            self::item('all_on_4', 'implants', 'arch', 'all_on_4', 3900, [
                'en' => 'All-on-4: 4 implants + fixed bridge (per jaw)',
                'it' => 'All-on-4: 4 impianti + ponte fisso (per arcata)',
                'de' => 'All-on-4: 4 Implantate + festsitzende Brücke (pro Kiefer)',
                'fr' => 'All-on-4 : 4 implants + bridge fixe (par arcade)',
                'sq' => 'All-on-4: 4 implante + urë fikse (për nofull)',
            ]),
            self::item('all_on_6', 'implants', 'arch', 'all_on_6', 4800, [
                'en' => 'All-on-6: 6 implants + fixed bridge (per jaw)',
                'it' => 'All-on-6: 6 impianti + ponte fisso (per arcata)',
                'de' => 'All-on-6: 6 Implantate + festsitzende Brücke (pro Kiefer)',
                'fr' => 'All-on-6 : 6 implants + bridge fixe (par arcade)',
                'sq' => 'All-on-6: 6 implante + urë fikse (për nofull)',
            ]),

            // Crowns and bridges
            self::item('crown_zirconia', 'prosthetics', 'tooth', 'crown', 230, [
                'en' => 'Zirconia crown',
                'it' => 'Corona in zirconia',
                'de' => 'Zirkonkrone',
                'fr' => 'Couronne en zircone',
                'sq' => 'Kurorë zirkoni',
            ]),
            self::item('crown_emax', 'prosthetics', 'tooth', 'crown', 280, [
                'en' => 'E.max crown (lithium disilicate)',
                'it' => 'Corona in E.max (disilicato di litio)',
                'de' => 'E.max-Krone (Lithiumdisilikat)',
                'fr' => 'Couronne E.max (disilicate de lithium)',
                'sq' => 'Kurorë E.max',
            ]),
            self::item('crown_metal_ceramic', 'prosthetics', 'tooth', 'crown', 150, [
                'en' => 'Metal-ceramic crown',
                'it' => 'Corona in metallo-ceramica',
                'de' => 'Metallkeramikkrone',
                'fr' => 'Couronne céramo-métallique',
                'sq' => 'Kurorë metal-qeramike',
            ]),
            self::item('crown_on_implant', 'prosthetics', 'tooth', 'crown', 280, [
                'en' => 'Zirconia crown on implant',
                'it' => 'Corona in zirconia su impianto',
                'de' => 'Zirkonkrone auf Implantat',
                'fr' => 'Couronne en zircone sur implant',
                'sq' => 'Kurorë zirkoni mbi implant',
            ]),
            self::item('bridge_zirconia', 'prosthetics', 'tooth', 'bridge', 230, [
                'en' => 'Bridge – zirconia (per unit)',
                'it' => 'Ponte in zirconia (per elemento)',
                'de' => 'Brücke – Zirkon (pro Glied)',
                'fr' => 'Bridge en zircone (par élément)',
                'sq' => 'Urë zirkoni (për element)',
            ]),
            self::item('bridge_metal_ceramic', 'prosthetics', 'tooth', 'bridge', 150, [
                'en' => 'Bridge – metal-ceramic (per unit)',
                'it' => 'Ponte in metallo-ceramica (per elemento)',
                'de' => 'Brücke – Metallkeramik (pro Glied)',
                'fr' => 'Bridge céramo-métallique (par élément)',
                'sq' => 'Urë metal-qeramike (për element)',
            ]),
            self::item('temporary_crown', 'prosthetics', 'tooth', 'temp_crown', 30, [
                'en' => 'Temporary crown',
                'it' => 'Corona provvisoria',
                'de' => 'Provisorische Krone',
                'fr' => 'Couronne provisoire',
                'sq' => 'Kurorë e përkohshme',
            ]),
            self::item('full_arch_zirconia', 'prosthetics', 'arch', 'hybrid_bridge', 2500, [
                'en' => 'Final zirconia bridge on implants (per jaw)',
                'it' => 'Ponte definitivo in zirconia su impianti (per arcata)',
                'de' => 'Definitive Zirkonbrücke auf Implantaten (pro Kiefer)',
                'fr' => 'Bridge définitif en zircone sur implants (par arcade)',
                'sq' => 'Urë përfundimtare zirkoni mbi implante (për nofull)',
            ]),

            // Dentures
            self::item('denture_complete', 'dentures', 'arch', 'denture', 450, [
                'en' => 'Complete denture (per jaw)',
                'it' => 'Protesi totale (per arcata)',
                'de' => 'Totalprothese (pro Kiefer)',
                'fr' => 'Prothèse complète (par arcade)',
                'sq' => 'Protezë totale (për nofull)',
            ]),
            self::item('denture_partial', 'dentures', 'arch', 'denture', 400, [
                'en' => 'Flexible partial denture (per jaw)',
                'it' => 'Protesi parziale flessibile (per arcata)',
                'de' => 'Flexible Teilprothese (pro Kiefer)',
                'fr' => 'Prothèse partielle flexible (par arcade)',
                'sq' => 'Protezë e pjesshme fleksibël (për nofull)',
            ]),

            // Cosmetic
            self::item('veneer_emax', 'cosmetic', 'tooth', 'veneer', 280, [
                'en' => 'E.max porcelain veneer',
                'it' => 'Faccetta in ceramica E.max',
                'de' => 'E.max-Keramikveneer',
                'fr' => 'Facette céramique E.max',
                'sq' => 'Faseta qeramike E.max',
            ]),
            self::item('veneer_composite', 'cosmetic', 'tooth', 'veneer', 120, [
                'en' => 'Composite veneer',
                'it' => 'Faccetta in composito',
                'de' => 'Komposit-Veneer',
                'fr' => 'Facette en composite',
                'sq' => 'Faseta kompozite',
            ]),
            self::item('whitening', 'cosmetic', 'mouth', 'whitening', 180, [
                'en' => 'Teeth whitening (in-office)',
                'it' => 'Sbiancamento dentale professionale',
                'de' => 'Professionelles Bleaching',
                'fr' => 'Blanchiment dentaire au fauteuil',
                'sq' => 'Zbardhim profesional i dhëmbëve',
            ]),
        ];
    }

    /**
     * @param  array<string, string>  $name
     * @return array{code: string, category: string, unit: string, visual: string, price: float, name: array<string, string>}
     */
    private static function item(string $code, string $category, string $unit, string $visual, float $price, array $name): array
    {
        return compact('code', 'category', 'unit', 'visual', 'price', 'name');
    }
}
