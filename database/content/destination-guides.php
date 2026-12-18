<?php

$dakLak = 'https://vietnam.travel/place-to-go/south-central-coast-central-highlands/dak-lak/';
$heritage = 'https://vietnam.travel/things-to-do/dak-lak-journey-land-heritage/';
$countryside = 'buon-ma-thuot-countryside-tour';
$daLatRide = 'buon-ma-thuot-to-da-lat-2-days';
$highlandsRide = 'central-highlands-discovery';
$daLatAdventure = 'buon-ma-thuot-to-da-lat-adventure';
$nhaTrangRide = 'buon-ma-thuot-to-nha-trang-highlands-coast';

return [
    'buon-ma-thuot' => [
        'cover' => 'overlook_riders',
        'tours' => [$countryside, $daLatRide],
        'en' => [
            'slug' => 'buon-ma-thuot-guide',
            'title' => 'Buon Ma Thuot travel guide',
            'excerpt' => 'Start with local coffee and the story of the Central Highlands, then make Buon Ma Thuot your base for rides to lakes, villages and waterfalls.',
            'visit' => 'Set aside a full day for the city. Pair a coffee tasting with the World Coffee Museum, then leave a separate day for a countryside ride.',
            'travel' => 'Begin in central Buon Ma Thuot and plan nearby stops by area. The tourism board lists coffee farms and the Serepok River sites as separate outings. Ask ahead about farm or village visits, and ask before photographing people or entering a home.',
            'check' => 'Check museum hours and whether a farm visit needs an appointment.',
            'sources' => ['Vietnam Tourism: Dak Lak' => $dakLak],
        ],
        'vi' => [
            'slug' => 'cam-nang-buon-ma-thuot',
            'title' => 'Cẩm nang khám phá Buôn Ma Thuột',
            'excerpt' => 'Bắt đầu bằng một ly cà phê và câu chuyện Tây Nguyên, rồi lấy Buôn Ma Thuột làm điểm xuất phát đi hồ, buôn làng và thác nước.',
            'visit' => 'Dành trọn một ngày cho thành phố. Bạn có thể thử cà phê địa phương và ghé Bảo tàng Thế giới Cà phê, sau đó dành một ngày riêng cho chuyến đi ngoại ô.',
            'travel' => 'Xuất phát từ trung tâm và nhóm các điểm dừng theo khu vực. Cẩm nang du lịch Đắk Lắk giới thiệu vùng trồng cà phê và các điểm ven sông Sêrêpốk như những chuyến đi riêng. Hẹn trước khi ghé nông trại hoặc buôn làng, và xin phép trước khi chụp ảnh người dân hay vào nhà.',
            'check' => 'Kiểm tra giờ mở cửa của bảo tàng và hỏi nông trại có cần đặt lịch trước hay không.',
            'sources' => ['Vietnam Tourism: Đắk Lắk' => $dakLak],
        ],
    ],
    'lak-lake' => [
        'cover' => 'lak_lake',
        'tours' => [$countryside, $daLatRide, $daLatAdventure],
        'en' => [
            'slug' => 'lak-lake-guide',
            'title' => 'Lak Lake travel guide',
            'excerpt' => 'Take a slower day by Lak Lake, where open water, low hills and M’nong lakeside communities offer a different view of Dak Lak.',
            'visit' => 'Allow half a day at the lake, with the rest of the day for the return ride from Buon Ma Thuot and stops along the way. Take time on the shore for photos or a walk before deciding whether to go out on the water.',
            'travel' => 'Plan Lak Lake as its own out-and-back stop or check whether your Da Lat itinerary actually includes it. Vietnam Tourism describes the traditional dugout canoes. If you choose a boat trip, confirm departure, life jackets and weather with the operator on arrival.',
            'check' => 'Confirm current boat services, pricing and access to any village you wish to visit.',
            'sources' => ['Vietnam Tourism: Lak Lake and Dak Lak heritage' => $heritage],
        ],
        'vi' => [
            'slug' => 'cam-nang-ho-lak',
            'title' => 'Cẩm nang khám phá Hồ Lắk',
            'excerpt' => 'Đi chậm lại bên Hồ Lắk để ngắm mặt nước, những dãy đồi thấp và tìm hiểu đời sống các cộng đồng M’nông ven hồ.',
            'visit' => 'Dành nửa ngày ở hồ và phần còn lại cho lượt đi về từ Buôn Ma Thuột cùng các điểm dừng dọc đường. Bạn có thể đi bộ hoặc chụp ảnh ven hồ trước khi quyết định có đi thuyền hay không.',
            'travel' => 'Có thể đi Hồ Lắk trong ngày hoặc hỏi trước xem lịch trình Đà Lạt bạn chọn có ghé hồ. Vietnam Tourism giới thiệu trải nghiệm thuyền độc mộc. Nếu đi thuyền, hãy hỏi người vận hành về điểm khởi hành, áo phao và thời tiết khi đến.',
            'check' => 'Xác nhận dịch vụ và giá thuyền hiện tại, cùng điều kiện tham quan buôn làng bạn muốn ghé.',
            'sources' => ['Vietnam Tourism: Hồ Lắk và di sản Đắk Lắk' => $heritage],
        ],
    ],
    'dray-nur' => [
        'cover' => 'waterfall',
        'tours' => [$countryside, $daLatRide, $daLatAdventure],
        'en' => [
            'slug' => 'dray-nur-waterfall-guide',
            'title' => 'Dray Nur Waterfall travel guide',
            'excerpt' => 'Follow the Serepok River to Dray Nur, a waterfall near Buon Ma Thuot where the broad cascade is the main reason to stop.',
            'visit' => 'Reserve half a day for the ride and the falls. Leave more time if you want a longer photography stop or a separate visit elsewhere in the countryside.',
            'travel' => 'Ask your driver for the Dray Nur visitor entrance when leaving Buon Ma Thuot. Use open visitor paths and allow time for wet or uneven ground. Keep back from the river and avoid entering closed areas during high water.',
            'check' => 'Verify opening hours, admission and which paths are open after recent rainfall.',
            'sources' => ['Vietnam Tourism: Dray Nur and the Serepok River' => $dakLak],
        ],
        'vi' => [
            'slug' => 'cam-nang-thac-dray-nur',
            'title' => 'Cẩm nang tham quan thác Dray Nur',
            'excerpt' => 'Theo dòng Sêrêpốk đến Dray Nur, nơi dòng nước đổ rộng qua vách đá tạo nên một điểm dừng nổi bật gần Buôn Ma Thuột.',
            'visit' => 'Dành nửa ngày cho chặng đường và thời gian tham quan. Nếu muốn thong thả chụp ảnh hoặc ghé thêm một điểm ở ngoại ô, hãy chừa nhiều thời gian hơn.',
            'travel' => 'Khi rời Buôn Ma Thuột, nhờ tài xế xác nhận đúng cổng khu tham quan Dray Nur. Đi trên lối đang mở, lưu ý nền ướt hoặc gồ ghề, giữ khoảng cách với mép sông và tránh khu vực đóng khi nước lên.',
            'check' => 'Hỏi lại giờ mở cửa, vé và các lối tham quan còn mở sau đợt mưa gần nhất.',
            'sources' => ['Vietnam Tourism: Thác Dray Nur và sông Sêrêpốk' => $dakLak],
        ],
    ],
    'da-lat' => [
        'cover' => 'da_lat',
        'tours' => [$daLatRide, $daLatAdventure],
        'en' => [
            'slug' => 'da-lat-guide',
            'title' => 'Da Lat travel guide',
            'excerpt' => 'After riding into Da Lat, take a day for lakeside walks, coffee and a slower look at the city beyond the mountain roads.',
            'visit' => 'Keep one full day after arrival. Start around Xuan Huong Lake, then choose either a central city visit or a longer outing to Trai Mat and Linh Phuoc Pagoda.',
            'travel' => 'Allow a separate riding day or follow the published route from Buon Ma Thuot. In town, Vietnam Tourism identifies Trai Mat as a journey on Da Lat’s local railway. Confirm the train timetable before making it part of your day.',
            'check' => 'Ask your guide about fog or rain on the approach and check current train times.',
            'sources' => ['Vietnam Tourism: Da Lat' => 'https://vietnam.travel/place-to-go/south-central-coast-central-highlands/dalat/'],
        ],
        'vi' => [
            'slug' => 'cam-nang-da-lat',
            'title' => 'Cẩm nang khám phá Đà Lạt',
            'excerpt' => 'Sau chặng đường đèo vào Đà Lạt, dành một ngày đi dạo bên hồ, uống cà phê và khám phá thành phố theo nhịp chậm hơn.',
            'visit' => 'Dành một ngày trọn vẹn sau khi đến. Bắt đầu quanh hồ Xuân Hương, rồi chọn tham quan trung tâm hoặc đi xa hơn đến Trại Mát và chùa Linh Phước.',
            'travel' => 'Dành một ngày riêng cho chặng di chuyển hoặc tham khảo lịch trình đã đăng từ Buôn Ma Thuột. Vietnam Tourism giới thiệu Trại Mát qua tuyến tàu địa phương của Đà Lạt. Hãy kiểm tra lịch tàu trước khi chốt kế hoạch.',
            'check' => 'Hỏi hướng dẫn viên về sương mù hoặc mưa trên cung đường đến và kiểm tra giờ tàu hiện tại.',
            'sources' => ['Vietnam Tourism: Đà Lạt' => 'https://vietnam.travel/vi/place-to-go/south-central-coast-central-highlands/dalat/'],
        ],
    ],
    'nha-trang' => [
        'cover' => 'nha_trang',
        'tours' => [$nhaTrangRide, 'buon-ma-thuot-to-nha-trang-2-days'],
        'en' => [
            'slug' => 'nha-trang-guide',
            'title' => 'Nha Trang travel guide',
            'excerpt' => 'Swap highland roads for the coast, with time for Nha Trang’s bayfront, seafood and the Po Nagar Cham Towers.',
            'visit' => 'Keep one day for the waterfront and Po Nagar. Add another day if you want a separate boat outing, subject to sea conditions. Vietnam Tourism identifies January to August as the generally sunnier period.',
            'travel' => 'Plan the ride down to the coast separately from any boat outing. The city has a central railway station, and Cam Ranh Airport is south of town, so allow additional time if you are continuing by plane.',
            'check' => 'Confirm the coastbound road, the weather for boat departures and the Po Nagar visitor hours.',
            'sources' => ['Vietnam Tourism: Nha Trang' => 'https://vietnam.travel/place-to-go/south-central-coast-central-highlands/nha-trang/'],
        ],
        'vi' => [
            'slug' => 'cam-nang-nha-trang',
            'title' => 'Cẩm nang khám phá Nha Trang',
            'excerpt' => 'Từ đường cao nguyên xuống biển, dành thời gian đi dạo ven vịnh Nha Trang, ăn hải sản và tìm hiểu Tháp Bà Ponagar.',
            'visit' => 'Dành một ngày cho bờ biển và Tháp Bà. Nếu muốn đi thuyền, hãy chừa thêm một ngày tùy điều kiện biển. Vietnam Tourism ghi nhận giai đoạn tháng 1 đến tháng 8 thường có nhiều ngày nắng hơn.',
            'travel' => 'Tách chặng xe xuống biển khỏi lịch đi thuyền. Ga nằm ở trung tâm thành phố, còn sân bay Cam Ranh ở phía nam, nên hãy tính thêm thời gian nếu bạn nối chuyến bằng máy bay.',
            'check' => 'Xác nhận tình trạng cung đường xuống biển, điều kiện chạy tàu và giờ tham quan Tháp Bà.',
            'sources' => ['Vietnam Tourism: Nha Trang' => 'https://vietnam.travel/vi/place-to-go/south-central-coast-central-highlands/nha-trang/'],
        ],
    ],
    'mang-den' => [
        'cover' => 'mang_den',
        'tours' => [$highlandsRide],
        'en' => [
            'slug' => 'mang-den-guide',
            'title' => 'Mang Den travel guide',
            'excerpt' => 'Make time for pine forests, Pa Sy Waterfall and a cool highland evening in Mang Den.',
            'visit' => 'Stay overnight if you can. Leave daylight for the waterfall and a short walk, and allow extra time if visibility drops on the plateau.',
            'travel' => 'The Vietnam National Authority of Tourism identifies National Highway 24 as an approach from Kon Tum city. Plan the longer ride from Buon Ma Thuot in daytime segments, with a warm layer and a rain layer available.',
            'check' => 'Ask which waterfall paths are open, and confirm road and weather conditions before starting the climb.',
            'sources' => ['Vietnam Tourism: Discover Mang Den' => 'https://vietnam.travel/things-to-do/discover-mang-den-vietnam/'],
        ],
        'vi' => [
            'slug' => 'cam-nang-mang-den',
            'title' => 'Cẩm nang khám phá Măng Đen',
            'excerpt' => 'Dành thời gian cho rừng thông, thác Pa Sỹ và một buổi tối mát lạnh trên cao nguyên Măng Đen.',
            'visit' => 'Nếu có thể, nên ở lại một đêm. Dành thời gian ban ngày cho thác và một đoạn đi bộ ngắn, đồng thời chừa thêm thời gian khi tầm nhìn trên cao nguyên giảm.',
            'travel' => 'Cục Du lịch Quốc gia Việt Nam giới thiệu Quốc lộ 24 là một hướng tiếp cận từ thành phố Kon Tum. Nên chia chặng dài từ Buôn Ma Thuột thành các đoạn chạy ban ngày, chuẩn bị sẵn áo ấm và áo mưa.',
            'check' => 'Hỏi lối xuống thác nào còn mở và xác nhận tình trạng đường, thời tiết trước khi lên đèo.',
            'sources' => ['Cục Du lịch Quốc gia Việt Nam: Khu du lịch sinh thái Măng Đen' => 'https://vietnamtourism.vn/index.php/tourism/items/2834'],
        ],
    ],
    'central-highlands' => [
        'cover' => 'pleiku',
        'tours' => [$highlandsRide, $daLatRide],
        'en' => [
            'slug' => 'central-highlands-guide',
            'title' => 'Central Highlands travel guide',
            'excerpt' => 'Build a ride around coffee country, lakes and mountain towns, with space to learn about the distinct communities of the Central Highlands.',
            'visit' => 'Allow several days rather than trying to cover the region in one ride. Pick a few priorities such as coffee around Buon Ma Thuot, Bien Ho near Pleiku or the pine country around Mang Den.',
            'travel' => 'Group stops around overnight bases and discuss the actual roads with your driver-guide. UNESCO documents gong culture across several provinces and many communities, so ask about a community-led visit and only attend a performance if the hosts offer it.',
            'check' => 'Confirm overnight stops, road conditions and permissions for any community visit with your guide.',
            'sources' => ['UNESCO: Space of gong culture' => 'https://ich.unesco.org/en/RL/space-of-gong-culture-00120', 'Vietnam Tourism: Dak Lak' => $dakLak],
        ],
        'vi' => [
            'slug' => 'cam-nang-tay-nguyen',
            'title' => 'Cẩm nang khám phá Tây Nguyên',
            'excerpt' => 'Lên hành trình qua vùng cà phê, hồ và thị trấn cao nguyên, dành thời gian tìm hiểu nét riêng của các cộng đồng Tây Nguyên.',
            'visit' => 'Dành vài ngày và chọn một số điểm ưu tiên, chẳng hạn vùng cà phê quanh Buôn Ma Thuột, Biển Hồ gần Pleiku hoặc rừng thông Măng Đen.',
            'travel' => 'Nhóm điểm dừng theo nơi nghỉ đêm và trao đổi đường đi cụ thể với hướng dẫn viên. UNESCO ghi nhận không gian văn hóa cồng chiêng trải rộng qua nhiều tỉnh và cộng đồng. Hãy hỏi về các chuyến thăm do cộng đồng tổ chức, và chỉ dự buổi diễn khi được chủ nhà mời.',
            'check' => 'Xác nhận nơi nghỉ, điều kiện đường đi và việc xin phép nếu muốn thăm cộng đồng.',
            'sources' => ['UNESCO: Không gian văn hóa cồng chiêng' => 'https://ich.unesco.org/en/RL/space-of-gong-culture-00120', 'Vietnam Tourism: Đắk Lắk' => $dakLak],
        ],
    ],
];
