<?php

/**
 * @ Author: Ibra Le Jorgo
 *
 * @ Email: ibralejorgo@gmail.com
 *
 * @ Create Time: Mercredi 30 Décembre 2026 15:45
 *
 * @ Description: Repères de départ de Cotonou et Abomey-Calavi, avec leur position.
 */

declare(strict_types=1);

namespace Database\Seeders;

/**
 * Positions tirées d'OpenStreetMap (© contributeurs OpenStreetMap, licence ODbL) ou relevées sur une carte.
 * L'équipe les vérifie dans le back-office avant l'ouverture : elles fixent le prix de la livraison.
 */
final class StartLandmarks
{
    /** Ville, puis nom, latitude, longitude. */
    public const BY_CITY = [
        'Cotonou' => [
            ['Place de l’Étoile Rouge', 6.3733, 2.4106], ['Marché Dantokpa', 6.3727, 2.4333], ['Aéroport de Cadjèhoun', 6.3573, 2.3844], ['Stade de l’Amitié, Kouhounou', 6.3860, 2.3800],
            ['Marché Saint-Michel', 6.3695, 2.4264], ['Carrefour Vêdoko', 6.3771, 2.3898], ['Marché Vêdoko', 6.3782, 2.3897], ['Marché de Fidjrossè', 6.3561, 2.3619], ['Fidjrossè', 6.3525, 2.3675],
            ['Carrefour Sainte-Rita', 6.3781, 2.4069], ['Marché Sainte-Rita', 6.3824, 2.4026], ['Hôpital CNHU', 6.3548, 2.4101], ['Marché Gbégamey', 6.3639, 2.4077], ['Gbégamey', 6.3641, 2.4130],
            ['Carrefour Akpakpa PK3', 6.3683, 2.4578], ['Marché PK3', 6.3703, 2.4616], ['Carrefour Agla', 6.3772, 2.3692], ['Agla', 6.3755, 2.3692], ['Fifadji', 6.3929, 2.4007], ['Zogbo', 6.3925, 2.3943],
            ['Mènontin', 6.3880, 2.3736], ['Hôpital de Mènontin', 6.3901, 2.3653], ['Kindonou', 6.3915, 2.3629], ['Marché de Kindonou', 6.3926, 2.3646], ['Houéyiho', 6.3724, 2.3940], ['Cadjèhoun', 6.3614, 2.3994],
            ['Haie Vive', 6.3552, 2.3976], ['Les Cocotiers', 6.3529, 2.3906], ['Carrefour Bon Pasteur', 6.3566, 2.3995], ['Aïbatin', 6.3622, 2.3801], ['Gbèdégbé', 6.3660, 2.3805], ['Hlazounto', 6.3636, 2.3660],
            ['Fiyégnon', 6.3544, 2.3718], ['Marché Sainte-Trinité', 6.3689, 2.3560], ['Ahogbohouè', 6.3756, 2.3858], ['Tonato', 6.3778, 2.3998], ['Mèdédjro', 6.3863, 2.4126], ['Vossa', 6.3888, 2.4161],
            ['Gbèdjromèdé', 6.3809, 2.4204], ['Aïdjèdo', 6.3796, 2.4218], ['Agata', 6.3850, 2.4227], ['Ahouansori', 6.3884, 2.4212], ['Djidjè', 6.3830, 2.4314], ['Hindé', 6.3791, 2.4335], ['Ladji', 6.3896, 2.4320],
            ['Marché de Ladji', 6.3888, 2.4345], ['Midombo', 6.3787, 2.4427], ['Carrefour Dédokpo', 6.3718, 2.4425], ['Missèbo', 6.3655, 2.4353], ['Ganhi', 6.3548, 2.4381], ['Zongo', 6.3569, 2.4273], ['Placodji', 6.3524, 2.4330],
            ['Xwlacodji', 6.3532, 2.4386], ['Carrefour Caboma', 6.3619, 2.4317], ['Carrefour Lègba', 6.3700, 2.4276], ['Carrefour 16 Ampoules', 6.3795, 2.4200], ['Mairie de Cotonou', 6.3760, 2.4131], ['Hôpital Bethesda', 6.3795, 2.4147],
            ['Hôpital Saint-Luc', 6.3847, 2.4028], ['Hôpital Saint-Jean', 6.3679, 2.3899], ['Hôpital de la mère et de l’enfant Lagune', 6.3616, 2.4382], ['Fondation Zinsou', 6.3626, 2.4207], ['Palais des Congrès, village artisanal', 6.3592, 2.4117],
            ['Erevan Hypermarket', 6.3490, 2.3870], ['Akpakpa-Dodomè', 6.3589, 2.4556], ['Carrefour La Béninoise', 6.3663, 2.4558], ['Carrefour PTT Akpakpa', 6.3670, 2.4646], ['Hôpital de Suru-Léré', 6.3819, 2.4629], ['Suru-Léré', 6.3767, 2.4669],
            ['Ayélawadjè', 6.3782, 2.4499], ['Minontchou', 6.3908, 2.4529], ['Yénawa', 6.3905, 2.4614], ['Kowégbo', 6.3865, 2.4713], ['Avotrou', 6.3789, 2.4720], ['Yagbé', 6.3719, 2.4696], ['Tanto', 6.3729, 2.4757],
            ['Marché Dégakon', 6.3688, 2.4787], ['Dandji', 6.3717, 2.4836], ['Carrefour Abattoir', 6.3689, 2.4851], ['Tokplégbé', 6.3658, 2.4905], ['Carrefour Le Bélier', 6.3698, 2.4948], ['Donaten', 6.3638, 2.4652],
        ],
        'Abomey-Calavi' => [
            ['Université d’Abomey-Calavi', 6.4161, 2.3420], ['Échangeur de Godomey', 6.3900, 2.3542], ['Marché de Godomey', 6.3914, 2.3436], ['Carrefour IITA', 6.4055, 2.3418], ['Carrefour Kpota', 6.4460, 2.3543], ['Marché de Calavi', 6.4477, 2.3587],
            ['Mairie d’Abomey-Calavi', 6.4595, 2.3552], ['Hôpital de zone de Calavi', 6.4736, 2.3430], ['Gare routière de Godomey', 6.3949, 2.3450], ['Salamey', 6.3919, 2.3446], ['Hlouacomey', 6.3954, 2.3494], ['Togoudo', 6.4071, 2.3345],
            ['Agonkanmey', 6.4065, 2.3366], ['Zogbadjè', 6.4236, 2.3348], ['Carrefour Zogbadjè', 6.4209, 2.3371], ['Tankpè', 6.4251, 2.3193], ['Carrefour Tankpè', 6.4242, 2.3205], ['Séminaire', 6.4431, 2.3336], ['Zoca', 6.4639, 2.3505],
            ['Agamandin', 6.4574, 2.3598], ['Aïfa', 6.4684, 2.3310], ['Tokan', 6.4531, 2.3163], ['Marché de Tokan', 6.4581, 2.3170], ['Marché de Togba', 6.4635, 2.3059], ['Houèto', 6.4360, 2.3067], ['Somè', 6.4539, 2.2986],
            ['Maria-Gléta', 6.4219, 2.3043], ['Womey', 6.4061, 2.3047], ['Marché de Womey', 6.4053, 2.3057], ['Atrokpocodji', 6.3916, 2.3235], ['Marché d’Atrokpocodji', 6.3942, 2.3272], ['Dèkoungbé', 6.3754, 2.3278], ['Sèdégbé', 6.3832, 2.3189],
            ['Lobozounkpa', 6.3835, 2.3088], ['Togbin', 6.3732, 2.3089], ['Cocotomey', 6.3918, 2.3012], ['Marché de Cocotomey', 6.3915, 2.3040], ['Cococodji', 6.3887, 2.2782], ['Zopah', 6.5012, 2.3540], ['Marché d’Akassato', 6.5044, 2.3657],
        ],
    ];

    /** Les plus connus, montrés avant même d'écrire. Six par ville : au-delà, on ne lit plus. */
    public const MAIN = [
        'Place de l’Étoile Rouge', 'Marché Dantokpa', 'Stade de l’Amitié, Kouhounou', 'Marché Saint-Michel', 'Carrefour Vêdoko', 'Hôpital CNHU',
        'Université d’Abomey-Calavi', 'Échangeur de Godomey', 'Carrefour IITA', 'Carrefour Kpota', 'Marché de Calavi', 'Carrefour Tankpè',
    ];
}
