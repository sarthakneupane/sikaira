<?php

/*
 * Loksewa Nayab Subba (Non-Technical) syllabus, approved 2081/03/20 BS, for the
 * Nepal Administration Service, General Administration Group. Chapters follow the
 * syllabus units and sections; topics follow their sub-units and listed contents.
 *
 * Keys are used by the question files to place questions.
 */
return [
    'examination' => [
        'name' => 'Loksewa Nayab Subba (Non-Technical)',
        'code' => 'NASU-NT',
        'organization' => 'Public Service Commission, Nepal (लोक सेवा आयोग)',
        'description' => 'Syllabus approved on 2081/03/20 BS, applicable from fiscal year 2081/82. Paper III follows the Nepal Administration Service, General Administration Group.',
    ],

    'levels' => [
        'STAGE-1' => [
            'name' => 'Stage I – Preliminary Examination',
            'description' => 'Screening examination. 100 full marks, 45 pass marks, 50 MCQs of 2 marks, 45 minutes. 20% of a question\'s marks are deducted for each wrong answer.',
        ],
        'STAGE-2' => [
            'name' => 'Stage II – Main Written Examination',
            'description' => 'Paper II and Paper III, each of 100 full marks, 40 pass marks and 2 hours 30 minutes.',
        ],
        'FINAL' => [
            'name' => 'Final Stage – Skill Test and Interview',
            'description' => 'Computer skill test (10 marks) and interview (30 marks).',
        ],
    ],

    'subjects' => [
        'NASU-GK' => [
            'level' => 'STAGE-1',
            'name' => 'General Knowledge (सामान्य ज्ञान)',
            'description' => 'Paper I: 30 questions, 60 marks.',
            'chapters' => [
                'universe' => ['name' => 'The Universe (ब्रह्माण्ड)', 'topics' => [
                    'solar-system' => 'Solar System (सौर्यमण्डल)',
                    'earth' => 'Origin and Motion of the Earth (पृथ्वीको उत्पत्ति र गति)',
                ]],
                'world-geography' => ['name' => 'World Geography (विश्वको भूगोल)', 'topics' => [
                    'continents' => 'Continents and Oceans (महादेश र महासागर)',
                    'coordinates' => 'Latitude, Longitude and Time (अक्षांश, देशान्तर र समय)',
                    'climate' => 'World Climate (हावापानी)',
                    'landforms' => 'Mountains and Rivers (पर्वत र नदी)',
                ]],
                'nepal-geography' => ['name' => 'Geography of Nepal (नेपालको भूगोल)', 'topics' => [
                    'physical' => 'Physical Features (भौगोलिक स्वरूप)',
                    'resources' => 'Natural Resources (प्राकृतिक स्रोत)',
                    'diversity' => 'Geographical Diversity and Life (भौगोलिक विविधता र जनजीवन)',
                    'climate' => 'Climate and Livelihoods (हावापानी र जनजीविका)',
                ]],
                'world-history' => ['name' => 'World History (विश्वको इतिहास)', 'topics' => [
                    'revolutions' => 'Charters and Revolutions (घोषणापत्र र क्रान्तिहरू)',
                    'modern-world' => 'World Wars and Independence Movements (विश्वयुद्ध र स्वतन्त्रता आन्दोलन)',
                ]],
                'nepal-history' => ['name' => 'History of Nepal (नेपालको इतिहास)', 'topics' => [
                    'ancient-medieval' => 'Ancient and Medieval Nepal (प्राचीन र मध्यकालीन नेपाल)',
                    'modern' => 'Modern Political History (आधुनिक राजनीतिक इतिहास)',
                ]],
                'society-culture' => ['name' => 'Social and Cultural Condition of Nepal (नेपालको सामाजिक तथा सांस्कृतिक अवस्था)', 'topics' => [
                    'society' => 'Customs, Religions, Languages and Arts (रीतिरिवाज, धर्म, भाषा र कला)',
                    'heritage' => 'Cultural Heritage (सांस्कृतिक सम्पदा)',
                ]],
                'economy' => ['name' => 'Economy and Development of Nepal (नेपालको आर्थिक अवस्था)', 'topics' => [
                    'sectors' => 'Agriculture, Industry, Trade and Tourism (कृषि, उद्योग, व्यापार र पर्यटन)',
                    'infrastructure' => 'Infrastructure and Services (पूर्वाधार र सेवा)',
                    'planning' => 'Planning and Financial System (योजना र वित्तीय प्रणाली)',
                ]],
                'science-health' => ['name' => 'Health, Science and Technology (स्वास्थ्य, विज्ञान र प्रविधि)', 'topics' => [
                    'impact' => 'Science and Technology in Daily Life (जनजीवनमा विज्ञान र प्रविधि)',
                    'emerging' => 'Alternative Energy, ICT and Biotechnology (वैकल्पिक ऊर्जा, सूचना प्रविधि र जैविक प्रविधि)',
                    'health' => 'Heredity, Health, Disease and Nutrition (वंशाणु, स्वास्थ्य, रोग र पोषण)',
                    'materials' => 'Materials of Daily Use (दैनिक प्रयोगका पदार्थ)',
                ]],
                'environment' => ['name' => 'Ecosystem and Environment (पारिस्थितिक प्रणाली र वातावरण)', 'topics' => [
                    'ecosystem' => 'Ecosystem and Biogeochemical Cycles (पारिस्थितिक प्रणाली र जैव-भू-रासायनिक चक्र)',
                    'conservation' => 'Sustainable Development, Biodiversity and Climate Change (दिगो विकास, जैविक विविधता र जलवायु परिवर्तन)',
                ]],
                'international' => ['name' => 'International Relations and Organizations (अन्तर्राष्ट्रिय सम्बन्ध र संघसंस्था)', 'topics' => [
                    'nepal-relations' => 'Nepal\'s Foreign Relations (नेपालको वैदेशिक सम्बन्ध)',
                    'united-nations' => 'United Nations System (संयुक्त राष्ट्रसंघ)',
                    'regional' => 'Regional Organizations (क्षेत्रीय संगठन)',
                ]],
                'current-affairs' => ['name' => 'Current Affairs (समसामयिक घटना)', 'topics' => [
                    'events' => 'National and International Events (राष्ट्रिय र अन्तर्राष्ट्रिय घटना)',
                    'awards-sports' => 'Personalities, Awards, Arts and Sports (व्यक्तित्व, पुरस्कार, कला र खेलकुद)',
                ]],
            ],
        ],

        'NASU-GMAT' => [
            'level' => 'STAGE-1',
            'name' => 'General Mental Ability Test (सामान्य बौद्धिक परीक्षण)',
            'description' => 'Paper I: 20 questions, 40 marks.',
            'chapters' => [
                'verbal' => ['name' => 'Verbal Reasoning (शाब्दिक तार्किक क्षमता)', 'topics' => [
                    'analogy' => 'Analogy (समरूपता)',
                    'classification' => 'Classification (वर्गीकरण)',
                    'coding' => 'Coding and Decoding (सङ्केत र अर्थ)',
                    'direction' => 'Direction and Distance (दिशा र दूरी)',
                    'ranking' => 'Ranking and Ordering (क्रम निर्धारण)',
                    'logic' => 'Logical Reasoning (तार्किक निष्कर्ष)',
                ]],
                'quantitative' => ['name' => 'Numerical Reasoning (सङ्ख्यात्मक तार्किक क्षमता)', 'topics' => [
                    'series' => 'Number Series (सङ्ख्या शृङ्खला)',
                    'arithmetic' => 'Mathematical Reasoning (गणितीय तर्क)',
                    'percentage' => 'Percentage, Ratio and Average (प्रतिशत, अनुपात र औसत)',
                    'profit-loss' => 'Profit and Loss (नाफा र नोक्सान)',
                    'time-work' => 'Time, Work and Distance (समय, काम र दूरी)',
                    'data' => 'Data Interpretation (तथ्याङ्क विश्लेषण)',
                    'calendar-clock' => 'Calendar and Clock (पात्रो र घडी)',
                ]],
                'non-verbal' => ['name' => 'Non-verbal Reasoning (अशाब्दिक तार्किक क्षमता)', 'topics' => [
                    'patterns' => 'Series and Patterns (शृङ्खला र ढाँचा)',
                    'figure-analogy' => 'Figure Analogy and Classification (आकृति समरूपता र वर्गीकरण)',
                    'images' => 'Mirror and Water Images (ऐना र पानी प्रतिबिम्ब)',
                    'spatial' => 'Cubes, Dice and Symmetry (घन, पासा र सममिति)',
                ]],
            ],
        ],

        'NASU-P2' => [
            'level' => 'STAGE-2',
            'name' => 'Contemporary Studies and Public Service Management (समसामयिक अध्ययन र सार्वजनिक सेवा व्यवस्थापन)',
            'description' => 'Paper II, common to all service groups. 100 full marks, 40 pass marks, 2 hours 30 minutes.',
            'chapters' => [
                'condition' => ['name' => 'Geographical, Social and Economic Condition of Nepal (नेपालको भौगोलिक, सामाजिक र आर्थिक अवस्था)', 'topics' => [
                    'physical-geography' => 'Physical Geography (भौतिक भूगोल)',
                    'political-geography' => 'Political Geography (राजनीतिक भूगोल)',
                    'water' => 'Climate and Water Resources (हावापानी र जलस्रोत)',
                    'forests' => 'Forest Resources (वन सम्पदा)',
                    'culture' => 'Religion, Castes, Languages and Culture (धर्म, जातजाति, भाषा र संस्कृति)',
                    'sectors' => 'Sectors of the Economy (अर्थतन्त्रका क्षेत्र)',
                    'actors' => 'Public, Private and Cooperative Sectors (सार्वजनिक, निजी र सहकारी क्षेत्र)',
                    'planning' => 'Planning and the Current Periodic Plan (योजना र चालु आवधिक योजना)',
                    'population' => 'Population, Urbanization and Migration (जनसङ्ख्या, सहरीकरण र बसाइँसराइ)',
                    'environment' => 'Environment, Biodiversity, Climate Change and Sustainable Development (वातावरण र दिगो विकास)',
                    'burning-issues' => 'Current Social and Economic Issues (ज्वलन्त सामाजिक र आर्थिक विषय)',
                    'current-events' => 'National and International Current Affairs (राष्ट्रिय र अन्तर्राष्ट्रिय समसामयिक घटना)',
                ]],
                'constitution' => ['name' => 'Constitutional System and Government (संवैधानिक व्यवस्था र सरकार)', 'topics' => [
                    'features' => 'Basic Features of the Constitution of Nepal (नेपालको संविधानका विशेषता)',
                    'rights' => 'Fundamental Rights, Duties and Directive Principles (मौलिक हक, कर्तव्य र निर्देशक सिद्धान्त)',
                    'structure' => 'State Structure and Distribution of Power (राज्यको संरचना र शक्ति बाँडफाँट)',
                    'organs' => 'Executive, Legislature and Judiciary (कार्यपालिका, व्यवस्थापिका र न्यायपालिका)',
                    'federalism' => 'Federalism and the Three Levels of Government (सङ्घीयता र तीन तहका सरकार)',
                    'civil-society' => 'Duties of Citizens and Civil Society (नागरिक कर्तव्य र नागरिक समाज)',
                    'law' => 'Meaning and Importance of Law (कानुनको अर्थ र महत्त्व)',
                    'sources-of-law' => 'Sources of Law and Precedent (कानुनका स्रोत र नजिर)',
                    'rule-of-law' => 'Rule of Law (विधिको शासन)',
                    'inclusion' => 'Inclusion and Proportional Representation (समावेशिता र समानुपातिक प्रतिनिधित्व)',
                    'democracy' => 'Democracy and Human Rights (लोकतन्त्र र मानव अधिकार)',
                    'information' => 'Right to Information and Transparency (सूचनाको हक र पारदर्शिता)',
                    'e-governance' => 'Electronic Governance (विद्युतीय शासन)',
                    'good-governance' => 'Good Governance and Anti-corruption (सुशासन र भ्रष्टाचार निवारण)',
                ]],
                'public-service' => ['name' => 'Public Service Operation and Management (सार्वजनिक सेवा सञ्चालन एवं व्यवस्थापन)', 'topics' => [
                    'office-concept' => 'Concept of Office Management (कार्यालय व्यवस्थापनको अवधारणा)',
                    'records' => 'Records Management (अभिलेख व्यवस्थापन)',
                    'communication' => 'Office Communication (कार्यालय सञ्चार)',
                    'mis' => 'Management Information System (व्यवस्थापन सूचना प्रणाली)',
                    'accounting' => 'Government Accounting and Auditing (सरकारी लेखा र लेखापरीक्षण)',
                    'financial-procedure' => 'Government Financial Procedures (आर्थिक कार्यविधि)',
                    'ledgers' => 'Stores, Revenue and Deposit Records (जिन्सी, राजस्व र धरौटी अभिलेख)',
                    'revenue' => 'Revenue Administration: Tax, Customs and Excise (राजस्व प्रशासन)',
                    'budget' => 'Government Budget (सरकारी बजेट)',
                    'civil-service' => 'Civil Service Act and Rules (निजामती सेवा ऐन र नियमावली)',
                    'manpower' => 'Human Resource Planning (जनशक्ति योजना)',
                    'subnational-service' => 'Provincial and Local Services (प्रदेश र स्थानीय सेवा)',
                    'delivery-concept' => 'Meaning and Importance of Public Service Delivery (सार्वजनिक सेवा प्रवाह)',
                    'delivery-methods' => 'Service Providers and Methods of Delivery (सेवा प्रदायक र माध्यम)',
                    'delivery-duties' => 'Provider Duties and Citizen Rights (सेवा प्रदायकको दायित्व र नागरिक अधिकार)',
                ]],
            ],
        ],

        'NASU-P3-GA' => [
            'level' => 'STAGE-2',
            'name' => 'Nepal Administration Service – General Administration Group (सामान्य प्रशासन समूह)',
            'description' => 'Paper III (service group subject). 100 full marks, 40 pass marks, 2 hours 30 minutes.',
            'chapters' => [
                'office' => ['name' => 'Office Operation and Organizational Behaviour (कार्यालय सञ्चालन र सङ्गठनात्मक व्यवहार)', 'topics' => [
                    'registration' => 'Registration, Dispatch, Filing and Correspondence (दर्ता, चलानी, फाइलिङ र पत्राचार)',
                    'drafting' => 'Notes, Proposals and Reports (टिप्पणी, प्रस्ताव र प्रतिवेदन)',
                    'public-relations' => 'Public Relations (जनसम्पर्क)',
                    'grievance' => 'Grievance Handling (गुनासो व्यवस्थापन)',
                    'meetings' => 'Meeting Management and Minutes (बैठक व्यवस्थापन र माइन्युट)',
                    'seminars' => 'Workshops and Seminars (गोष्ठी र सेमिनार)',
                    'records' => 'Records Management (अभिलेख व्यवस्थापन)',
                    'progress' => 'Monthly and Annual Progress (मासिक र वार्षिक प्रगति)',
                    'stores-ledger' => 'Stores Ledger (जिन्सी खाता)',
                    'procurement-forms' => 'Indent, Purchase Order and Receipt Forms (माग फारम, खरिद आदेश र दाखिला प्रतिवेदन)',
                    'job-description' => 'Job Description and Delegation of Authority (कार्य विवरण र अधिकार प्रत्यायोजन)',
                    'inspection' => 'Office Inspection and Monitoring (कार्यालय निरीक्षण र अनुगमन)',
                    'disposal' => 'Disposal of Administrative Work (प्रशासकीय कार्य फर्छ्यौट)',
                    'norms' => 'Organizational Norms and Status System (सङ्गठनात्मक मान्यता र हैसियत प्रणाली)',
                ]],
                'administration' => ['name' => 'Administration and Management (प्रशासन तथा व्यवस्थापन)', 'topics' => [
                    'public-administration' => 'Introduction to Public Administration (सार्वजनिक प्रशासनको परिचय)',
                    'development-administration' => 'Public and Development Administration (सार्वजनिक र विकास प्रशासन)',
                    'personnel' => 'Civil Service Appointment, Transfer, Promotion, Conduct and Discipline (कर्मचारी प्रशासन)',
                    'organization' => 'Organization, Objectives and Structure (सङ्गठन र यसको संरचना)',
                    'ciaa' => 'Commission for the Investigation of Abuse of Authority (अख्तियार दुरुपयोग अनुसन्धान आयोग)',
                    'psc' => 'Public Service Commission (लोक सेवा आयोग)',
                    'auditor-general' => 'Office of the Auditor General (महालेखा परीक्षकको कार्यालय)',
                    'opmcm' => 'Office of the Prime Minister and Council of Ministers (प्रधानमन्त्री तथा मन्त्रिपरिषद्को कार्यालय)',
                    'mofaga' => 'Ministry of Federal Affairs and General Administration (सङ्घीय मामिला तथा सामान्य प्रशासन मन्त्रालय)',
                    'parliament-secretariat' => 'Federal Parliament Secretariat (सङ्घीय संसद सचिवालय)',
                    'management' => 'Concept of Management (व्यवस्थापनको अवधारणा)',
                    'leadership' => 'Leadership, Decision Making and Motivation (नेतृत्व, निर्णय र उत्प्रेरणा)',
                    'control' => 'Control and Coordination (नियन्त्रण र समन्वय)',
                    'group-dynamics' => 'Group Dynamics (समूह गतिशीलता)',
                    'change' => 'Organizational Change and Development (सङ्गठन परिवर्तन र विकास)',
                    'time' => 'Time Management (समय व्यवस्थापन)',
                ]],
                'legal' => ['name' => 'Legal Provisions on Public Service Management (सार्वजनिक सेवा व्यवस्थापन सम्बन्धी कानुनी व्यवस्था)', 'topics' => [
                    'allocation-rules' => 'Government of Nepal (Allocation of Business) Rules (कार्य विभाजन नियमावली)',
                    'local-government' => 'Law on Local Government Operation (स्थानीय सरकार सञ्चालन सम्बन्धी कानुन)',
                    'local-administration' => 'Local Administration Act, 2028 (स्थानीय प्रशासन ऐन, २०२८)',
                    'good-governance-act' => 'Good Governance (Management and Operation) Act, 2064 (सुशासन ऐन, २०६४)',
                    'public-procurement' => 'Public Procurement Law (सार्वजनिक खरिद सम्बन्धी कानुन)',
                    'information-law' => 'Right to Information Law (सूचनाको हक सम्बन्धी कानुन)',
                    'fiscal' => 'Financial Procedures and Fiscal Accountability Law (आर्थिक कार्यविधि तथा वित्तीय उत्तरदायित्व)',
                    'disaster' => 'Disaster Risk Reduction and Management Law (विपद् जोखिम न्यूनीकरण तथा व्यवस्थापन)',
                    'money-laundering' => 'Money Laundering Prevention (सम्पत्ति शुद्धीकरण निवारण)',
                    'parliament-law' => 'Federal Parliament Secretariat Act, 2064 and Employee Administration Rules, 2065 (सङ्घीय संसद सचिवालय ऐन र नियमावली)',
                ]],
            ],
        ],

        'NASU-CST' => [
            'level' => 'FINAL',
            'name' => 'Computer Skill Test (कम्प्युटर सीप परीक्षण)',
            'description' => 'Practical test, 10 marks.',
            'chapters' => [],
        ],

        'NASU-INT' => [
            'level' => 'FINAL',
            'name' => 'Interview (अन्तर्वार्ता)',
            'description' => 'Oral, 30 marks.',
            'chapters' => [],
        ],
    ],
];
