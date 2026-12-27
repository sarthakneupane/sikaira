<?php

/*
 * General Knowledge questions that demonstrate the review workflow, keyed by situation.
 * Format: see Database\Seeders\Concerns\SeedsQuestions. QuestionWorkflowSeeder plays each one.
 */
return [
    'draft_incomplete' => ['nepal-geography.diversity', 'easy',
        ['फेवा ताल कुन सहरमा रहेको छ?', 'In which city is Phewa Lake situated?'],
        [['पोखरा', 'Pokhara']],
        [],
        ['Workflow Demo', 'Nepal Geography']],

    'draft_ready' => ['nepal-geography.physical', 'medium',
        ['क्षेत्रफलका आधारमा नेपालको सबैभन्दा सानो जिल्ला कुन हो?', 'Which is the smallest district of Nepal by area?'],
        [['भक्तपुर', 'Bhaktapur'], ['ललितपुर', 'Lalitpur'], ['काठमाडौं', 'Kathmandu'], ['पर्वत', 'Parbat']],
        ['भक्तपुर जिल्ला करिब ११९ वर्ग किलोमिटरमा फैलिएको छ।', 'Bhaktapur district covers about 119 square kilometres.'],
        ['Workflow Demo', 'Nepal Geography']],

    'in_review' => ['nepal-history.modern', 'easy',
        ['नेपालको वर्तमान संविधान कहिले जारी भएको थियो?', 'When was the present Constitution of Nepal promulgated?'],
        [['२०७२ असोज ३', '3 Ashoj 2072'], ['२०६३ माघ १', '1 Magh 2063'], ['२०४७ कात्तिक २३', '23 Kartik 2047'], ['२०७२ वैशाख १', '1 Baisakh 2072']],
        ['संविधान सभाबाट बनेको नेपालको संविधान २०७२ असोज ३ गते जारी भयो। २०६३ माघ १ अन्तरिम संविधान र २०४७ कात्तिक २३ नेपाल अधिराज्यको संविधान जारी भएको मिति हो।', 'The Constitution drafted by the Constituent Assembly was promulgated on 3 Ashoj 2072. The other earlier dates belong to the Interim Constitution (2063) and the 2047 Constitution.'],
        ['Workflow Demo', 'Constitution']],

    'sent_back' => ['nepal-geography.physical', 'medium',
        ['नेपाल र चीनले सगरमाथाको नयाँ उचाइ कुन सन्‌मा संयुक्त रूपमा घोषणा गरे?', 'In which year did Nepal and China jointly announce the new height of Sagarmatha?'],
        ['2020', '2015', '2018', '2022'],
        ['दुई देशले ८ डिसेम्बर २०२० मा ८८४८.८६ मिटर उचाइ घोषणा गरे।', 'The two countries announced a height of 8848.86 m on 8 December 2020.'],
        ['Workflow Demo', 'Nepal Geography']],

    'rejected' => ['nepal-geography.resources', 'easy',
        ['नेपालको सबैभन्दा ठूलो ताल कुन हो?', 'Which is the biggest lake of Nepal?'],
        [['रारा', 'Rara'], ['शे-फोक्सुण्डो', 'Shey Phoksundo'], ['तिलिचो', 'Tilicho'], ['फेवा', 'Phewa']],
        ['रारा क्षेत्रफलका आधारमा सबैभन्दा ठूलो ताल हो।', 'Rara is the largest lake by surface area.'],
        ['Workflow Demo', 'Nepal Geography']],

    'published_with_draft' => ['society-culture.society', 'medium',
        ['नेपालमा जम्मा कति स्थानीय तह छन्?', 'How many local levels are there in Nepal?'],
        ['753', '744', '775', '750'],
        ['नेपालमा ६ महानगरपालिका, ११ उपमहानगरपालिका, २७६ नगरपालिका र ४६० गाउँपालिका गरी ७५३ स्थानीय तह छन्।', 'There are 753: 6 metropolitan cities, 11 sub-metropolitan cities, 276 municipalities and 460 rural municipalities.'],
        ['Workflow Demo', 'Public Administration']],

    'archived' => ['nepal-geography.diversity', 'easy',
        ['सङ्घीय संरचना लागू हुनुअघि नेपालमा कतिवटा विकास क्षेत्र थिए?', 'How many development regions did Nepal have before the federal restructuring?'],
        ['5', '3', '7', '14'],
        ['पूर्वाञ्चल, मध्यमाञ्चल, पश्चिमाञ्चल, मध्यपश्चिमाञ्चल र सुदूरपश्चिमाञ्चल गरी पाँच विकास क्षेत्र थिए।', 'The five were the Eastern, Central, Western, Mid-Western and Far-Western development regions.'],
        ['Workflow Demo', 'Public Administration']],

    'restored' => ['society-culture.heritage', 'easy',
        ['नेपालको राष्ट्रिय पन्छी कुन हो?', 'Which is the national bird of Nepal?'],
        [['डाँफे', 'Danphe (Himalayan monal)'], ['मुनाल', 'Satyr tragopan'], ['कालिज', 'Kalij pheasant'], ['सारस', 'Sarus crane']],
        ['नेपालको संविधानले डाँफेलाई राष्ट्रिय पन्छी तोकेको छ। नेपालीमा मुनाल भनिने पन्छी छुट्टै प्रजाति (Satyr tragopan) हो।', 'The Constitution names the Danphe as the national bird. The bird called munal in Nepali is a different species, the satyr tragopan.'],
        ['Workflow Demo', 'Culture and Society']],
];
