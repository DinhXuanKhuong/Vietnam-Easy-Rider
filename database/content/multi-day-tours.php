<?php

// Planning distances and saddle times are estimates, pending a guide's route check.
// Each day contains: destination, km, riding minutes, photo key, EN title/activities, VI title/activities.
// The start of each day is the preceding day's destination.
return [
    'places' => [
        'bmt' => ['Buon Ma Thuot', 'Buôn Ma Thuột'],
        'lak' => ['Lak Lake', 'Hồ Lắk'],
        'dalat' => ['Da Lat', 'Đà Lạt'],
        'pleiku' => ['Pleiku', 'Pleiku'],
        'kontum' => ['Kon Tum', 'Kon Tum'],
        'mangden' => ['Mang Den', 'Măng Đen'],
        'nhatrang' => ['Nha Trang', 'Nha Trang'],
        'khamduc' => ['Kham Duc', 'Khâm Đức'],
        'hoian' => ['Hoi An', 'Hội An'],
        'langco' => ['Lang Co', 'Lăng Cô'],
        'hue' => ['Hue', 'Huế'],
        'gianghia' => ['Gia Nghia', 'Gia Nghĩa'],
        'cattien' => ['Cat Tien', 'Cát Tiên'],
        'dongxoai' => ['Dong Xoai', 'Đồng Xoài'],
        'saigon' => ['Ho Chi Minh City', 'TP. Hồ Chí Minh'],
        'dilinh' => ['Di Linh', 'Di Linh'],
        'muine' => ['Mui Ne', 'Mũi Né'],
    ],
    'tours' => [
        [
            'slugs' => ['buon-ma-thuot-to-da-lat-adventure', 'buon-ma-thuot-di-da-lat-phieu-luu'],
            'cover' => 'da_lat',
            'en' => [
                'Buon Ma Thuot to Da Lat Adventure',
                'Ride from Dak Lak coffee country to Lak Lake, then climb through farmland into Da Lat.',
                ['Dray Nur waterfall', 'Lak Lake at dusk', 'Da Lat’s pine hills'],
                'Spend an extra day in Da Lat. Plan a slow circuit around Xuan Huong Lake and the central market, with time for a coffee stop before drop-off.',
            ],
            'vi' => [
                'Hành trình Buôn Ma Thuột – Đà Lạt',
                'Từ vùng cà phê Đắk Lắk qua Hồ Lắk, rồi leo dốc qua những thửa ruộng để vào Đà Lạt.',
                ['Thác Dray Nur', 'Hồ Lắk lúc chiều xuống', 'Đồi thông Đà Lạt'],
                'Dành thêm một ngày ở Đà Lạt để dạo Hồ Xuân Hương, ghé chợ trung tâm và nghỉ uống cà phê trước khi trả khách.',
            ],
            'days' => [
                ['lak', 95, 180, 'waterfall', 'Basalt falls and a lakeside evening', 'Set out from Buon Ma Thuot for the Dray Nur area. Continue through coffee and rice country to Lak Lake, leaving time for a walk by the water.', 'Thác bazan và chiều bên hồ', 'Rời Buôn Ma Thuột đến khu vực thác Dray Nur. Qua vùng cà phê và đồng lúa để đến Hồ Lắk, dành thời gian đi bộ ven hồ.'],
                ['dalat', 165, 300, 'da_lat', 'From the rice plain to the pine hills', 'Leave the lake behind for the climb toward Da Lat. Pause where safe to see how the fields change with elevation, then finish in town.', 'Từ cánh đồng lúa lên đồi thông', 'Rời hồ để lên Đà Lạt. Dừng ở vị trí an toàn để ngắm ruộng vườn thay đổi theo độ cao, rồi kết thúc tại thành phố.'],
            ],
        ],
        [
            'slugs' => ['buon-ma-thuot-to-nha-trang-highlands-coast', 'buon-ma-thuot-di-nha-trang-tu-cao-nguyen-ra-bien'],
            'cover' => 'nha_trang',
            'en' => [
                'Buon Ma Thuot to Nha Trang',
                'Cross from Dak Lak’s coffee plateau to Lak Lake and Da Lat before descending to the coast.',
                ['Lak Lake', 'Da Lat’s market and coffee', 'Nha Trang bay'],
                'Add a day in Nha Trang for a visit to the Po Nagar towers and a walk along the bay. Ask about current opening hours and entry costs.',
            ],
            'vi' => [
                'Buôn Ma Thuột – Nha Trang',
                'Từ cao nguyên cà phê Đắk Lắk qua Hồ Lắk và Đà Lạt trước khi đổ đèo xuống biển.',
                ['Hồ Lắk', 'Chợ Đà Lạt và cà phê', 'Vịnh Nha Trang'],
                'Thêm một ngày ở Nha Trang để ghé Tháp Bà Ponagar và đi dạo ven vịnh. Hỏi đội ngũ về giờ mở cửa và vé tham quan.',
            ],
            'days' => [
                ['lak', 90, 170, 'lak_lake', 'A first day in Dak Lak', 'Start with coffee country outside Buon Ma Thuot, then make time for a waterfall stop if access allows. Spend the late afternoon at Lak Lake.', 'Ngày đầu ở Đắk Lắk', 'Qua vùng cà phê ngoại ô Buôn Ma Thuột và ghé thác nếu đường vào phù hợp. Dành cuối buổi chiều ở Hồ Lắk.'],
                ['dalat', 165, 300, 'da_lat', 'Highland farms and Da Lat', 'Climb into the cooler hills. Allow time for farm views and a short visit to the market district after arrival.', 'Nông trại vùng cao và Đà Lạt', 'Lên vùng đồi mát hơn, dừng ngắm nông trại và ghé khu chợ khi tới thành phố.'],
                ['nhatrang', 140, 260, 'nha_trang', 'Mountain descent to the bay', 'Take the highland-to-coast road chosen by your guide for current conditions. Finish near Nha Trang’s waterfront.', 'Đổ đèo về phía vịnh', 'Đi theo tuyến cao nguyên xuống biển do hướng dẫn viên chọn theo điều kiện đường. Kết thúc gần bờ biển Nha Trang.'],
            ],
        ],
        [
            'slugs' => ['central-highlands-discovery', 'kham-pha-tay-nguyen'],
            'cover' => 'mang_den',
            'en' => [
                'Central Highlands Discovery',
                'Follow the plateau north from Buon Ma Thuot through Pleiku and Kon Tum to the pine forests of Mang Den.',
                ['Bien Ho near Pleiku', 'Kon Tum wooden cathedral', 'Pa Sy waterfall and Dak Ke Lake'],
                'Stay one more night in Mang Den and spend the extra day around Dak Ke Lake or the local coffee farms. Confirm any farm or village visit with your guide.',
            ],
            'vi' => [
                'Khám phá Tây Nguyên',
                'Men theo cao nguyên từ Buôn Ma Thuột qua Pleiku, Kon Tum và đến rừng thông Măng Đen.',
                ['Biển Hồ gần Pleiku', 'Nhà thờ gỗ Kon Tum', 'Thác Pa Sỹ và hồ Đắk Ke'],
                'Ở thêm một đêm tại Măng Đen, dành ngày mở rộng dạo hồ Đắk Ke hoặc tìm hiểu vườn cà phê. Hỏi hướng dẫn viên trước khi ghé vườn hay làng.',
            ],
            'days' => [
                ['pleiku', 185, 330, 'pleiku', 'From the coffee plateau to Pleiku', 'Leave Buon Ma Thuot in the morning and cross the farming country north of the city. If daylight allows, visit the Bien Ho viewpoint outside Pleiku.', 'Từ cao nguyên cà phê đến Pleiku', 'Khởi hành buổi sáng, qua vùng nông nghiệp phía bắc Buôn Ma Thuột. Nếu còn đủ ánh sáng, ghé điểm ngắm Biển Hồ gần Pleiku.'],
                ['kontum', 65, 135, 'kon_tum', 'Pleiku lakes and the Dak Bla river', 'Leave time for Bien Ho if you missed it yesterday. Continue to Kon Tum for the wooden cathedral and a look at the Dak Bla riverside.', 'Biển Hồ và sông Đắk Bla', 'Ghé Biển Hồ nếu chưa đi ngày trước. Tiếp tục đến Kon Tum để xem nhà thờ gỗ và dạo ven sông Đắk Bla.'],
                ['mangden', 65, 135, 'mang_den', 'Village landscapes and the climb to Mang Den', 'Pass the Kon Klor area with time for the river crossing. Climb into pine country and pause near Dak Ke Lake upon arrival.', 'Qua Kon Klor, lên Măng Đen', 'Qua khu vực Kon Klor và dành thời gian ngắm sông. Leo lên vùng rừng thông, ghé hồ Đắk Ke khi đến nơi.'],
                ['mangden', null, null, 'mang_den', 'Waterfall and forest day', 'Plan a local outing to Pa Sy waterfall and a short forest walk if conditions suit. End the tour in Mang Den.', 'Thác và rừng thông', 'Dự kiến ghé thác Pa Sỹ và đi bộ một đoạn trong rừng nếu điều kiện phù hợp. Kết thúc tour tại Măng Đen.'],
            ],
        ],
        [
            'slugs' => ['buon-ma-thuot-to-hoi-an-highland-route', 'buon-ma-thuot-di-hoi-an-qua-tay-nguyen'],
            'cover' => 'hoi_an',
            'en' => [
                'Buon Ma Thuot to Hoi An',
                'Take the slower road north through Pleiku and Kon Tum, then cross the mountains to the Thu Bon river.',
                ['Kon Tum wooden cathedral', 'Khâm Đức mountain country', 'My Son and Hoi An'],
                'Add a day in Hoi An for a countryside loop through rice fields and a walk in the Ancient Town. Agree on any museum or heritage tickets separately.',
            ],
            'vi' => [
                'Buôn Ma Thuột – Hội An',
                'Đi chậm qua Pleiku và Kon Tum, rồi vượt vùng núi để về bên sông Thu Bồn.',
                ['Nhà thờ gỗ Kon Tum', 'Đường núi Khâm Đức', 'Mỹ Sơn và Hội An'],
                'Dành thêm một ngày ở Hội An để đi qua đồng lúa ngoại ô và dạo phố cổ. Thống nhất riêng các vé bảo tàng hoặc di sản.',
            ],
            'days' => [
                ['pleiku', 185, 330, 'overlook_riders', 'Coffee country to Pleiku', 'Leave Buon Ma Thuot and ride north through farming country. Break up the day with market and coffee stops before reaching Pleiku.', 'Qua vùng cà phê đến Pleiku', 'Từ Buôn Ma Thuột đi về phía bắc qua vùng nông nghiệp. Dừng ở chợ và quán cà phê trước khi đến Pleiku.'],
                ['kontum', 65, 135, 'kon_tum', 'Bien Ho and the wooden cathedral', 'Make time for the lakeside viewpoint near Pleiku. Explore the wooden cathedral and the riverside in Kon Tum after arriving.', 'Biển Hồ và nhà thờ gỗ', 'Dành thời gian ở điểm ngắm hồ gần Pleiku. Đến Kon Tum, ghé nhà thờ gỗ và khu vực ven sông.'],
                ['khamduc', 175, 330, 'kon_tum', 'Across the mountain corridor', 'Follow the inland road past Dak To and Ngoc Hoi. Allow time for mountain-road conditions, then overnight near Kham Duc.', 'Qua hành lang miền núi', 'Theo đường nội địa qua Đắk Tô và Ngọc Hồi. Dành thêm thời gian cho đường đèo, rồi nghỉ quanh Khâm Đức.'],
                ['hoian', 140, 270, 'hoi_an', 'Downstream to the Thu Bon', 'Descend toward the Thu Bon valley. Consider a My Son visit if time and opening hours allow, then continue to Hoi An.', 'Xuôi đường về Thu Bồn', 'Xuống thung lũng Thu Bồn. Có thể ghé Mỹ Sơn nếu kịp giờ mở cửa, rồi tiếp tục đến Hội An.'],
                ['hoian', null, null, 'hoi_an', 'Hoi An on foot', 'Start near the river and leave time for the old streets before your tour ends in Hoi An.', 'Đi bộ khám phá Hội An', 'Bắt đầu bên sông, dành thời gian dạo các con phố trước khi kết thúc tour tại Hội An.'],
            ],
        ],
        [
            'slugs' => ['buon-ma-thuot-to-hue-motorbike-tour', 'buon-ma-thuot-di-hue-bang-xe-may'],
            'cover' => 'hue',
            'en' => [
                'Buon Ma Thuot to Hue',
                'Follow an inland mountain route to Hoi An, then cross the Hai Van Pass to Hue.',
                ['Pleiku and Kon Tum', 'Hoi An riverfront', 'Hai Van Pass and Hue'],
                'Add another day in Hue for a royal tomb or a craft village visit. Confirm opening hours and which admission fees apply before setting out.',
            ],
            'vi' => [
                'Buôn Ma Thuột – Huế',
                'Qua đường núi nội địa đến Hội An, rồi vượt đèo Hải Vân để vào Huế.',
                ['Pleiku và Kon Tum', 'Bờ sông Hội An', 'Đèo Hải Vân và Huế'],
                'Thêm một ngày tại Huế để ghé lăng vua hoặc làng nghề. Kiểm tra giờ mở cửa và các vé cần mua trước khi đi.',
            ],
            'days' => [
                ['pleiku', 185, 330, 'overlook_riders', 'Northbound from Buon Ma Thuot', 'Leave the city for coffee and pepper country. Break up the northbound ride at roadside villages before reaching Pleiku.', 'Khởi hành về phía bắc', 'Qua vùng cà phê và hồ tiêu ngoài thành phố. Dừng nghỉ tại các làng ven đường trước khi tới Pleiku.'],
                ['kontum', 65, 135, 'kon_tum', 'Lakeshore to riverside', 'Take a morning look at Bien Ho. Continue to the Dak Bla river and visit the wooden cathedral if it is open.', 'Từ bờ hồ đến ven sông', 'Ngắm Biển Hồ buổi sáng, sau đó đến sông Đắk Bla và ghé nhà thờ gỗ nếu mở cửa.'],
                ['khamduc', 175, 330, 'kon_tum', 'Into the Truong Son mountains', 'Ride through Dak To and Ngoc Hoi before the winding approach to Kham Duc. Your guide chooses stops and checks road conditions.', 'Vào dãy Trường Sơn', 'Qua Đắk Tô và Ngọc Hồi trước khi đến đoạn đường quanh co vào Khâm Đức. Hướng dẫn viên chọn điểm dừng và kiểm tra đường.'],
                ['hoian', 140, 270, 'hoi_an', 'From mountain roads to Hoi An', 'Descend toward the Thu Bon valley, with a possible stop at My Son, and reach Hoi An in the afternoon if the ride runs to plan.', 'Từ đường núi về Hội An', 'Xuống thung lũng Thu Bồn, có thể ghé Mỹ Sơn và đến Hội An buổi chiều nếu lịch chạy xe thuận lợi.'],
                ['langco', 85, 170, 'hai_van', 'Across the Hai Van Pass', 'Ride north past Da Nang and follow the pass when conditions allow. Leave time to see Lang Co Bay and Lap An Lagoon.', 'Qua đèo Hải Vân', 'Đi về phía bắc qua Đà Nẵng và vượt đèo khi điều kiện cho phép. Dành thời gian ngắm vịnh Lăng Cô và đầm Lập An.'],
                ['hue', 70, 145, 'hue', 'Lagoon roads to Hue', 'Continue toward Hue along the lagoon corridor if the conditions are suitable. Finish the riding day beside the Perfume River.', 'Theo đường ven đầm vào Huế', 'Tiếp tục về Huế theo tuyến ven đầm nếu điều kiện phù hợp. Kết thúc ngày chạy xe bên sông Hương.'],
                ['hue', null, null, 'hue', 'Imperial Hue on foot', 'Set aside a slow morning for the Imperial City or the riverfront before ending the tour in Hue.', 'Đi bộ trong lòng cố đô', 'Dành một buổi sáng thong thả cho Đại Nội hoặc bờ sông trước khi kết thúc tour tại Huế.'],
            ],
        ],
        [
            'slugs' => ['buon-ma-thuot-to-ho-chi-minh-city-motorbike-tour', 'buon-ma-thuot-di-tp-ho-chi-minh-bang-xe-may'],
            'cover' => 'saigon',
            'en' => [
                'Buon Ma Thuot to Ho Chi Minh City',
                'Work south through Dak Nong and forest country before reaching the outskirts of Ho Chi Minh City.',
                ['Dak Nong coffee country', 'Cat Tien forest edge', 'Cu Chi area and Saigon'],
                'Add a day to finish with a walk through central Ho Chi Minh City, or use the extra time for a separately arranged Cu Chi visit before the final drop-off.',
            ],
            'vi' => [
                'Buôn Ma Thuột – TP. Hồ Chí Minh',
                'Đi về phía nam qua Đắk Nông và vùng ven rừng trước khi đến ngoại ô TP. Hồ Chí Minh.',
                ['Vùng cà phê Đắk Nông', 'Vùng ven rừng Cát Tiên', 'Củ Chi và Sài Gòn'],
                'Thêm một ngày để dạo trung tâm TP. Hồ Chí Minh hoặc dành thời gian cho chuyến ghé Củ Chi được sắp xếp riêng trước khi trả khách.',
            ],
            'days' => [
                ['gianghia', 135, 255, 'waterfall', 'Basalt and coffee in Dak Nong', 'Leave Buon Ma Thuot toward Dak Nong. Ask your guide whether a waterfall stop fits local access and the day’s road conditions.', 'Đất bazan và cà phê Đắk Nông', 'Rời Buôn Ma Thuột về phía Đắk Nông. Hỏi hướng dẫn viên xem điều kiện đường và lối vào có phù hợp để ghé thác hay không.'],
                ['cattien', 170, 310, 'cat_tien', 'Ride to the forest edge', 'Travel through farm roads toward the Cat Tien area. Plan a riverside walk near the park approach; any park entry is arranged separately.', 'Đến vùng ven rừng', 'Qua vùng nông nghiệp đến khu vực Cát Tiên. Có thể dạo ven sông gần lối vào vườn quốc gia; việc vào vườn cần sắp xếp riêng.'],
                ['dongxoai', 130, 250, 'cat_tien', 'Small towns of the southeast', 'Set out through the eastern lowlands for Dong Xoai. Pause at a local market or roadside café before arriving.', 'Qua các thị trấn Đông Nam Bộ', 'Đi qua vùng thấp phía đông để đến Đồng Xoài. Ghé chợ hoặc quán ven đường trước khi vào thành phố.'],
                ['saigon', 120, 250, 'saigon', 'Approaching Ho Chi Minh City', 'Plan the approach with your guide to account for traffic. A Cu Chi area stop may fit before the final drop-off.', 'Vào TP. Hồ Chí Minh', 'Thống nhất đường vào thành phố với hướng dẫn viên để tính đến giao thông. Có thể dừng khu vực Củ Chi trước khi trả khách.'],
            ],
        ],
        [
            'slugs' => ['buon-ma-thuot-to-mui-ne-highlands-coast', 'buon-ma-thuot-di-mui-ne-tu-cao-nguyen-ra-bien'],
            'cover' => 'mui_ne',
            'en' => [
                'Buon Ma Thuot to Mui Ne',
                'Ride from Lak Lake through the tea and coffee country near Di Linh to Mui Ne’s fishing coast.',
                ['Lak Lake', 'Di Linh’s farming country', 'Mui Ne harbour and dunes'],
                'Spend an extra day near Mui Ne for the fishing harbour and a dune stop in cooler hours. Agree vehicle access and any entry costs in advance.',
            ],
            'vi' => [
                'Buôn Ma Thuột – Mũi Né',
                'Từ Hồ Lắk qua vùng chè và cà phê quanh Di Linh để đến bờ biển làng chài Mũi Né.',
                ['Hồ Lắk', 'Vùng nông nghiệp Di Linh', 'Bến cá và đồi cát Mũi Né'],
                'Dành thêm một ngày ở Mũi Né để ghé bến cá và đồi cát vào giờ mát. Thống nhất trước đường vào và các chi phí nếu có.',
            ],
            'days' => [
                ['lak', 85, 165, 'lak_lake', 'Coffee fields and Lak Lake', 'Leave Buon Ma Thuot through coffee country and plan a waterfall stop if access allows. Arrive at the lake with time to walk the shore.', 'Từ rẫy cà phê đến Hồ Lắk', 'Rời Buôn Ma Thuột qua vùng cà phê và ghé thác nếu lối vào phù hợp. Đến hồ trước tối để có thời gian dạo ven bờ.'],
                ['dilinh', 170, 315, 'lak_lake', 'Into the southern highlands', 'Climb away from the lake basin and continue west of Da Lat toward Di Linh. Break the ride in the agricultural hills.', 'Vào vùng cao nguyên phía nam', 'Rời lòng chảo ven hồ, men phía tây Đà Lạt hướng về Di Linh. Dừng nghỉ giữa vùng đồi nông nghiệp.'],
                ['muine', 145, 280, 'mui_ne', 'From the hills to a fishing coast', 'Descend from Di Linh toward the coast using the road chosen for the day. Finish near Mui Ne’s harbour or your agreed drop-off.', 'Từ đồi cao xuống làng chài', 'Từ Di Linh xuống biển theo tuyến phù hợp trong ngày. Kết thúc gần bến cá Mũi Né hoặc điểm trả đã thống nhất.'],
            ],
        ],
    ],
];
