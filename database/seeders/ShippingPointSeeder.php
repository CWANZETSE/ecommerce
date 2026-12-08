<?php

namespace Database\Seeders;

use App\Models\ShippingPoint;
use Illuminate\Database\Seeder;

class ShippingPointSeeder extends Seeder
{
    public function run(): void
    {
        $regions = [
            'NAIROBI ' => [
                ['G4S National Courier Hub Embakasi', 'North Airport Road,Bobmill Complex', 'Behind Bank of Africa'],
                ['ABC Place, Nairobi', 'Waiyaki Way,ABC Total Petrol Station', 'Total petrol Station'],
                ['Airport JKIA, Nairobi', 'Cargo Road, ABC Total Petrol Station', 'Outside Cargo Center'],
                ['Buruburu', 'Mumias road,Buruburu Shoping centre', 'Opposite Quickmart S/Market'],
                ['CBD - Afya Center, Nairobi', 'Tom Mboya,Oillibya petro station', 'Oillibya petro station Opp Afya Center'],
                ['CBD - Hilton Arcade,Nairobi', 'Hilton Acade,Hilton Arcade', 'Hilton Acade-Office1'],
                ['CBD - Koinange Street Nairobi', 'Koinange street,KAPS Parking', 'Private parking Opp Chai house'],
                ['CBD - Moi Avenue Nairobi', 'Moi Avenue,KAPS Parking', 'Opposite KCB Bank'],
                ['CBD - Standard street, Nairobi', 'Standard Street', 'Opposite CBA Bank'],
                ['Community Area, Nairobi', 'Community Area,G4S Van', 'Kenya National Library Parking'],
                ['Dagoretti', 'Ngong road,Total petrol Station', 'Total petrol Station'],
                ['Eastleigh', 'Captain Mungai,CNR Investment Office G25', 'Eastleigh- Nairobi Road'],
                ['Hurligham', 'Argwings Kodhek rd,APA Arcade', 'Hurligurm at Kenol Petrol Station'],
                ['Industrial Area', 'Enterprise Road,Total Petrol Station', 'Enterprise Road at Likoni Junction Total Petrol Station'],
                ['G4S Head Office Service Center', 'Witu Road,G4S Headoffice', 'G4S Head office, off Lusaka Road'],
                ['Karen', 'Ngong road,Shell Petrol Station', 'Opposite Karen Police Station'],
                ['Kirinyaga Road', 'Kirinyanga Road,Shell Petrol Station', 'Kirinyanga Road Opposite Shell Petrol'],
                ['Lavington', 'James Gichuru Road,G4S Caravan', 'Shell Petrol Station Next to Lavington mall'],
                ['Limuru Road, Nairobi', 'Limuru Road,Total Petrol Station', 'Total Petrol Station next to Aga khan primary school'],
                ['Nairobi Safari Club', 'Monvovia Street,Safari club Annex', 'Nairobi Safari Club Parking'],
                ['Ngara', 'Chambers road,Mawa Court', 'Mawa Court Opp Mburungar'],
                ['Riverside', 'Riverside Drive,German Embassy', 'German Embassy'],
                ['Survey, Nairobi', 'Thika Road,At Shell Petrol Station Roasters', null],
                ['UN Gigiri', 'Limuru road,Rubis Petrol Station', 'Kobil Petrol Station Next to Java'],
                ['Utawala', 'Eastern Bypass,G4S Van', 'Shell Petrol Station Near Utawala'],
                ['Westlands', 'Ring road,Shell Petrol Station', null],
                ['Willson Airport', 'Wilson Entrance Rd,G4S Van', 'Opposite Shell petrol Station'],
                ['Kampus Mall, Nairobi', 'University Way,Kampus Mall', 'Opposite Central Police Station'],
            ],

            'CENTRAL ' => [
                ['Gatundu', 'Kinare Rd, Landmark house', 'Landmark house'],
                ['Kamakis', 'Eastern Bypass, Shell Petrol Station', 'Near KFC'],
                ['Kamakis', 'Eastern Bypass, G4S Van', 'Shell Petrol Station Kamakis'],
                ['Karatina', 'Commercial street, phalm house', 'Off Commercial street'],
                ['Kerugoya', 'Kutus-Kagumo road, ANCHOR plaza', 'opposite church house behind family bank.'],
                ['Kiambu', 'Off Kiambu road, Diana House', 'Diana House,First Floor Next to Fred Pharmacy'],
                ['Kikuyu', 'Ivory towers', 'Same Building with KPLC'],
                ['Limuru', 'Town primary, Opp Manga Hotel', 'Opp Manga Hotel Next to Town primary'],
                ['Makuyu-Kenol', 'Kenol -Makuyu, Golan House', 'Golan House'],
                ['Murang\'a', 'Uhuru highway, Ngeka centre', 'Ngeka Centre'],
                ['Mwea', 'Mwea-Embu road, G4S Caravan', 'Mwea-Embu road Next to co-operative bank Mwea'],
                ['Narumoru', 'Nyeri - Nanyuki road, 82 building', 'Opposite Chieni supermaket'],
                ['Njambini', 'njambini - magumu rd, opp Tulaga Service station', 'Opposite Tulaga Service station'],
                ['Nyeri', 'Kimathi way, Kona hauthi building', 'Opposite :GPO'],
                ['Olkalou', 'Gilgil - nyahururu rd, Hezca building town centre', 'Next to Equity Bank'],
                ['Othaya', 'Kianganda, G4S Van', 'Opposite KCB bank'],
                ['Ruiru', 'Kiambu rd, Oil libya petro station', 'Oil libya petro station'],
                ['Thika', 'Uhuru Street, Wande house', 'Wande house'],
            ],

            'COAST ' => [
                ['Cinemax Mombasa', 'Main nyali road, Cinemax Complex', 'Cinemax Complex'],
                ['Diani', 'Beach road, Umbi Complex', 'Barclays Shopping Center'],
                ['Hola', 'Hospital road, Opposite NHIF', 'Opposite NHIF'],
                ['Kilifi', 'Malindi Road, Top life', 'Malindi Road Few meters from Tuskys Supermaket'],
                ['Kwale', 'Kwale Kinango road', 'Next to Golden Guest House'],
                ['Lamu', 'seafront road, Near Golden Guest Hse', null],
                ['Malindi', 'Lamu road, Malindi Complex', 'Between Nakumatt and Malindi Casino'],
                ['Mariakani', 'Voi-Mombasa Highway', 'After Mariakani police station towards Mombasa'],
                ['Moi Avenue, Mombasa', 'G4S Caravan', 'Outside Uhuru Gardens-Closed'],
                ['Mombasa', 'Off Nyerere Rd', 'next to Nakumatt Likoni'],
                ['Mtwapa', 'Mtwapa-Kilifi rd, G4S Caravan', 'Mtwapa mall opposite Mtwapa weighbridge'],
                ['Nkuruma rd, Mombasa', 'Nkuruma rd, NSSF Building', 'NSSF Bldg Nkuruma rd'],
                ['Nyali', 'Nyali road, Tiffanys Village Centre Nyali', 'behind Kenol petrol station Nyali-Tiffans Village centre'],
                ['Taveta', 'Taveta Challa Hotel', 'Next to Taveta Challa Hotel'],
                ['Voi', 'Bazaar street, Maghonyi plaza', null],
                ['Watamu', 'Watamu, Kalumas Building', 'Opposite Watamu S/Market, next to Kobil P/Station'],
                ['Wundanyi', 'Mwatate -wundanyi rd, Next to Barclays Bank', 'Next to Barclays Bank'],
            ],

            'EASTERN ' => [
                ['Athiriver', 'Chaster acade', 'Opposite Athiriver Mining'],
                ['Chuka', 'Nairobi - Meru rd, Digital house', 'Next to Gulf Energy'],
                ['Emali', 'Mombasa road, Rehoboth Building', 'Next to Posta Building'],
                ['Embu', 'Helie Selassie Avenue, Kimjoy Building', 'Kimjoy Building'],
                ['Isiolo', 'Marsabit rd, Moti Pearl hotel Building', 'Moti Pearl hotel BLDG'],
                ['Kibwezi', 'Market street', 'Market street'],
                ['Kitui', 'Munguti Road, Mulinge Building', 'Mulinge Bulding Munguti Road'],
                ['Machakos', 'Mbolu Malu Road, Kinyali Building', null],
                ['Marsabit', 'Marsabit Town, Dachacha House', 'right next to Equity Bank'],
                ['Matuu', 'Songa Lane, Labonde house', 'Labonde house'],
                ['Maua', 'Opposite maua police station, Robins h/care building', 'Opposite Barclays Maua Robins BLDG'],
                ['Meru', 'Kenyatta Highway, Mohammed Moti Building', 'Opposite Meru Police station'],
                ['Mtito Andei', 'Mtito- lukenya road, Near total petrol station', 'Next to Total petrol station'],
                ['Mwingi', 'Nzaluni Road, Ethiopian version', 'Opposite Theluji Pharmacy'],
                ['Nkubu', 'Nkubu Embu rd, Central plaza', 'Off Nkubu Embu rd Central plaza'],
                ['Tala', 'Kangundo road, Tala house', 'Near KCB'],
                ['Wote', '', 'next to mombasa maize millers'],
            ],

            'RIFT VALLEY ' => [
                ['Bomet', 'Kisii Rd KFA Building', 'Kisii Rd KFA Building'],
                ['Club Road, Nakuru', 'Club road, G4S Caravan', 'Next to DT DOBIE'],
                ['Eldama Ravine', 'Eldoret rd, Opposite chemtany agrovet building', 'Opposite Chemtany Chemist'],
                ['Eldoret', 'Uganda road', 'Main Offices Next to Pauls Bakery'],
                ['Gilgil', 'Stage road, Addis building', null],
                ['Iten', 'At Co-op Bank Iten', 'At the Co-op bank'],
                ['Kabarnet', 'Elijah Chelagat Street, Stadium View Building', 'Stadium View Bldg Elijah Chelagat Street.'],
                ['Kajiado', 'Along Nairobi - Namanga Road, Kajiado', 'Simba Center Opposite KCB'],
                ['Kakuma', 'UNHCR', null],
                ['Kapenguria', 'Makutano main street, Jamii Building', 'next to Toror chemist'],
                ['Kapsabet', 'Main street, Lessos Building', null],
                ['Kenyatta Avenue Nakuru', 'Kenyatta Avenue, Lessos Building', 'Outside CK Patel Building'],
                ['Kenyatta Avenue Nyahururu', 'Kenyatta Avenue, Mbaria Complex', null],
                ['Kericho', 'Nakuru-Kericho Highway, Jiwa Shamji Building', null],
                ['Kiligolis', 'Bank street', 'Next to Equity Bank, Opp. KWFT'],
                ['Kitale', 'Moi avenue, Lulu house', 'opp law courts'],
                ['Litein', 'kericho -kisii rd, Teguto plaza', 'Main Street -Tegutwo Plaza'],
                ['Lodwar', 'Equity Street, Mwakacumvi Building', 'next to tumaini medical clinic'],
                ['Loitoktok', 'Loitoktok illasit Rd, Ledada House', null],
                ['Lokichogio', 'KATE Farm', null],
                ['Marigat', 'Uchumi Building', 'Outside Uchumi Bldg Opposite KCB'],
                ['Moi University Eldoret', 'Moi University, Administration Block', 'Administration Block'],
                ['Moi\'s Bridge Kitale', 'Tenai street block 64, chera travellers building', 'chera travellers building opp KCB'],
                ['Molo', 'Molo Kericho rd, Next to KWFT', 'Opposite Faulu Kenya'],
                ['Moses Mudavadi Road Nakuru', 'Moses Mudavadi road, Wabcom house', 'Opposite IEBC'],
                ['Naivasha', 'Moi Road, Viewers park', 'Viewers park along Moi Rd'],
                ['Nakuru', 'West road, Tapoo building', 'Opposite Westside mall'],
                ['Namanga', '', 'Near Equity Bank'],
                ['Nandi Hills', 'Henry Kosgei street', null],
                ['Nandi Street, Eldoret', 'Elijah Chelagat Street', 'Nandi Street Opposite . Moiben Connections'],
                ['Ronald Ngala Street, Eldoret', 'Ronald Ngala St., Barngetuny plaza', 'Ronald Ngala St. next to Barngetuny plaza'],
                ['Sotik', 'Off Kisii - Kericho Highway, Nyati House', 'Off Kisii - Kericho Highway'],
                ['Tempo Road, Kericho', 'Tempo Rd, G4S Caravan', 'Next Family Bank'],
                ['Utalii Street, Eldoret', 'Utalii Street, G4S Van Outside KVDA', 'Utalii Street next to KVDA plaza'],
            ],

            'NYANZA ' => [
                ['Awendo', 'NBK Building Kisii -Isebania', 'NBK Building Kisii -Isebania'],
                ['Awoli House, Kisumu', 'Odinga Oginga Street', 'Behind BBK'],
                ['Bondo', 'Bondo-Usenge road', 'Bondo-Usenge road'],
                ['Homabay', 'Bank Road', 'Sonyacco Plaza Coop Bank Building'],
                ['Kehancha', 'Green point Petroleum', 'Opposite NCPB Offices'],
                ['Keroka', 'Kisii-Nairobi Highway', 'off Masimba junction'],
                ['Kisii', 'Sansora road', 'Off hosp.road'],
                ['Kisumu', 'Kisumu-Nairobi road', 'Nakumatt Megacity'],
                ['Mbita', 'Mbita Road', 'Opposite Police Station'],
                ['Migori', 'Nyasare Road', 'Opposite Uyoma Chemist'],
                ['Nyamira', 'kisii - nyabite road', 'Next to Family Bank'],
                ['Obote Road, Kisumu', 'Obote Road, Near CMC Motors', 'Obote Road'],
                ['Ogembo', 'ogembo -tabaka route, opp wakenya pamoja sacco next to ogembo law court', 'Next to Ogembo law Courts, opp. Wakenya Pamoja Sacco'],
                ['Oyugis', 'Kisii-Kisumu Highway', 'Opp. Posta'],
                ['Rongo', 'Rongo-Homabay road', 'Behind Municipal Mkt'],
                ['Siaya', 'Stima street, Tinola Building', 'Opp KWFT'],
                ['Tivoli', 'Law court road, Near Kisumu Law court', 'Opposite Tivoli Centre'],
                ['Ugunja', 'Luanda-Busia road, Anco Plaza', 'Luanda-Busia road'],
            ],

            'WESTERN ' => [
                ['Bungoma', 'Mumias Rd, Adams Plaza', 'Opposite Coast Bus'],
                ['Busia', 'Kampala street', 'Opposite Equity Bank'],
                ['Butere', 'Butere Corner, Violet mkwabo Building', 'near Airtel Booster'],
                ['Kakamega', 'Mluri Street, Kotecha Plaza', 'Opposite . Kakamega Primary'],
                ['Kimilili', 'Main stage, Kamusinga Plaza', 'Near main stage'],
                ['Luanda', 'Kisumu-Busia Road, Reffa Aboli building', 'Kisumu-Busia Road'],
                ['Malaba', 'Malaba-Bungoma rd, Tassia Building', 'Next Tassia Supermarket, Opposite OilLibya'],
                ['Malava', 'Kakamega-Webuye Rd', 'next to K.W.F.T.'],
                ['Mbale', 'Mbale-Kakamega Road, Amollo Building', 'Next to ANC Office'],
                ['Mumias', 'Lumino Road, Survival Tower', 'behind Barclays Bank'],
                ['Webuye', 'Moi Avenue, Mama Asha Building', 'Opposite KPLC Office'],
            ],

            'NORTHERN KENYA' => [
                ['Garissa', 'kenyatta road, Maendeleo plaza', 'Maendeleo plaza ground floor'],
                ['Kakuma', 'UNHCR', null],
                ['Lodwar', 'Equity Street, Mwakacumvi Building', 'next to tumaini medical clinic'],
                ['Lokichogio', 'KATE Farm', null],
            ],
        ];

        foreach ($regions as $region => $centers) {
            foreach ($centers as [$center, $street, $directionTip]) {
                ShippingPoint::updateOrCreate(
                    [
                        'courier' => 'G4S',
                        'region' => $region,
                        'center' => $center,
                        'street' => $street,
                    ],
                    [
                        'direction_tip' => $directionTip ?: null,
                        'fee' => 0.00,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
