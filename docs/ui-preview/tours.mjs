export const start = ['Buon Ma Thuot', 'Buôn Ma Thuột'];

export const tourContacts = {
  display: '+84 772 219 890',
  mobile: 'tel:+84772219890',
  whatsapp: 'https://wa.me/84772219890',
  zalo: 'https://zalo.me/84772219890',
  instagram: 'https://www.instagram.com/vietnam_dalat_easyrider/',
};

export const tours = [
  {
    id: 'da-lat', destination: ['Da Lat', 'Đà Lạt'], image: 'da-lat-fields', nights: 1,
    booking: {
      prices: { en: 75, vi: 2000000 },
      changeNoticeDays: 10,
      included: [
        ['Hotel accommodation', 'Phòng khách sạn'],
        ['Admission fees for sightseeing stops', 'Vé vào cửa các điểm tham quan'],
      ],
    },
    summary: [
      'Two days in the Central Highlands, from the Dray Nur and Dray Sap waterfall area to Lak Lake and the farms around Da Lat.',
      'Hai ngày qua Tây Nguyên, từ khu vực thác Dray Nur và Dray Sáp đến Hồ Lắk và vùng nông trại ven Đà Lạt.',
    ],
    highlights: [
      ['Waterfalls near Buon Ma Thuot', 'Cụm thác gần Buôn Ma Thuột'],
      ['An overnight stop by Lak Lake', 'Một đêm bên Hồ Lắk'],
      ['Mountain roads and coffee farms around Ta Nung', 'Đường đèo và vườn cà phê vùng Tà Nung'],
    ],
    legs: [
      [
        ['Buon Ma Thuot → Dray Nur / Dray Sap → Lak Lake', 'Buôn Ma Thuột → Dray Nur / Dray Sáp → Hồ Lắk'],
        [
          'Meet your guide in Buon Ma Thuot and head southwest toward the Dray Nur and Dray Sap waterfall area. Allow time for a local lunch and a countryside stop, then continue to Lak Lake. If timing and access allow, end the afternoon with a walk around Jun Village. Spend the night near the lake.',
          'Gặp hướng dẫn viên tại Buôn Ma Thuột, sau đó đi về phía tây nam tới khu vực thác Dray Nur và Dray Sáp. Dành thời gian ăn trưa và dừng chân ở vùng nông thôn trước khi tiếp tục đến Hồ Lắk. Nếu thời gian và điều kiện tiếp cận phù hợp, đi bộ quanh buôn Jun vào cuối buổi chiều. Nghỉ đêm gần hồ.',
        ],
      ],
      [
        ['Lak Lake → Ta Nung → Da Lat', 'Hồ Lắk → Tà Nung → Đà Lạt'],
        [
          'Start the morning by Lak Lake before riding into the hills toward Da Lat. Discuss a stop in Ta Nung’s coffee country or, time permitting, a visit to Linh An Pagoda. Finish the ride in Da Lat at a drop-off point agreed with your guide.',
          'Bắt đầu buổi sáng bên Hồ Lắk rồi đi theo đường cao nguyên về Đà Lạt. Có thể ghé vùng cà phê Tà Nung hoặc chùa Linh Ẩn nếu đủ thời gian. Kết thúc hành trình tại Đà Lạt ở điểm trả khách đã thống nhất với hướng dẫn viên.',
        ],
      ],
    ],
  },
  {
    id: 'nha-trang', destination: ['Nha Trang', 'Nha Trang'], image: 'nha-trang-coast',
    summary: ['Leave the coffee plateau for the coast, through farmland and the foothills east of Buon Ma Thuot.', 'Từ cao nguyên cà phê về biển, qua nông trại và vùng chân núi phía đông Buôn Ma Thuột.'],
    legs: [
      [['Buon Ma Thuot → Nha Trang', 'Buôn Ma Thuột → Nha Trang'], ['Start in coffee country. Make your way down through the foothills toward Nha Trang Bay, with stops agreed with your guide.', 'Khởi hành qua vùng cà phê rồi xuống vùng chân núi về vịnh Nha Trang. Thống nhất điểm dừng với hướng dẫn viên.']],
    ],
  },
  {
    id: 'hoi-an', destination: ['Hoi An', 'Hội An'], image: 'hoi-an-river',
    summary: ['Follow the Central Highlands north through Pleiku and Kon Tum before descending to Hoi An.', 'Đi dọc Tây Nguyên qua Pleiku và Kon Tum trước khi xuống Hội An.'],
    legs: [
      [['Buon Ma Thuot → Pleiku', 'Buôn Ma Thuột → Pleiku'], ['Ride north through coffee and pepper country and spend the evening in Pleiku.', 'Đi về phía bắc qua vùng cà phê, hồ tiêu và nghỉ tối tại Pleiku.']],
      [['Pleiku → Kon Tum', 'Pleiku → Kon Tum'], ['Take the highland roads toward Kon Tum and leave time to see the town’s wooden church.', 'Theo đường cao nguyên đến Kon Tum và dành thời gian ghé nhà thờ gỗ.']],
      [['Kon Tum → Kham Duc', 'Kon Tum → Khâm Đức'], ['Follow sections of the Ho Chi Minh Road through valleys and forested hills to Kham Duc.', 'Theo các đoạn đường Hồ Chí Minh qua thung lũng và đồi rừng đến Khâm Đức.']],
      [['Kham Duc → Hoi An', 'Khâm Đức → Hội An'], ['Descend through Quang Nam toward Hoi An, where the ride ends near the old town.', 'Xuống vùng thấp qua Quảng Nam và kết thúc chuyến đi ở Hội An, gần phố cổ.']],
    ],
  },
  {
    id: 'mui-ne', destination: ['Mui Ne', 'Mũi Né'], image: 'mui-ne-harbour',
    summary: ['Ride from the highlands to Mui Ne’s fishing harbour and dunes via Dak Mil and Di Linh.', 'Từ cao nguyên đến làng chài và đồi cát Mũi Né, qua Đắk Mil và Di Linh.'],
    legs: [
      [['Buon Ma Thuot → Dak Mil', 'Buôn Ma Thuột → Đắk Mil'], ['Explore the waterfall country southwest of the city before continuing to Dak Mil.', 'Qua vùng thác phía tây nam thành phố rồi tiếp tục đến Đắk Mil.']],
      [['Dak Mil → Di Linh', 'Đắk Mil → Di Linh'], ['Travel south through plantation country and the hills around Di Linh.', 'Đi về phía nam qua vùng nông trại và đồi cao quanh Di Linh.']],
      [['Di Linh → Mui Ne', 'Di Linh → Mũi Né'], ['Leave the highland hills for the coast, with time for the dunes or the fishing harbour.', 'Rời cao nguyên xuống biển, dành thời gian ghé đồi cát hoặc làng chài.']],
    ],
  },
  {
    id: 'saigon', destination: ['Saigon (Ho Chi Minh City)', 'Sài Gòn (TP.HCM)'], image: 'saigon-skyline',
    summary: ['A southbound route from coffee country through Dong Xoai and Cu Chi to Ho Chi Minh City.', 'Từ vùng cà phê đi về phía nam, qua Đồng Xoài và Củ Chi trước khi đến TP.HCM.'],
    legs: [
      [['Buon Ma Thuot → Dong Xoai', 'Buôn Ma Thuột → Đồng Xoài'], ['Head south through plantation country to Dong Xoai, keeping the day focused on the overland ride.', 'Đi về phía nam qua vùng cây công nghiệp tới Đồng Xoài, dành phần lớn ngày cho hành trình đường bộ.']],
      [['Dong Xoai → Cu Chi → Saigon', 'Đồng Xoài → Củ Chi → Sài Gòn'], ['Continue toward Cu Chi. A history stop can be arranged before the final stretch into the city.', 'Tiếp tục về Củ Chi. Có thể sắp xếp điểm dừng tìm hiểu lịch sử trước khi vào thành phố.']],
    ],
  },
  {
    id: 'mekong-delta', destination: ['Mekong Delta', 'Đồng bằng sông Cửu Long'], image: 'mekong-river',
    summary: ['Continue from the highlands into the waterways of Ben Tre and Can Tho.', 'Từ Tây Nguyên về miền sông nước Bến Tre và Cần Thơ.'],
    legs: [
      [['Buon Ma Thuot → Dong Xoai', 'Buôn Ma Thuột → Đồng Xoài'], ['Travel south through the highlands to Dong Xoai.', 'Theo đường phía nam Tây Nguyên đến Đồng Xoài.']],
      [['Dong Xoai → Cu Chi → Ben Tre', 'Đồng Xoài → Củ Chi → Bến Tre'], ['Approach the delta via Cu Chi and continue into Ben Tre’s river and coconut country.', 'Qua Củ Chi rồi vào vùng sông nước và vườn dừa Bến Tre.']],
      [['Ben Tre → Can Tho', 'Bến Tre → Cần Thơ'], ['Follow delta roads toward Can Tho. Ask your guide about a market visit if timing allows.', 'Theo đường miền Tây về Cần Thơ. Hỏi hướng dẫn viên về điểm dừng ở chợ nếu thời gian phù hợp.']],
    ],
  },
  {
    id: 'countryside', destination: ['Countryside loop', 'Vòng quanh ngoại ô'], image: 'highland-waterfall', loop: true,
    summary: ['A day around Buon Ma Thuot with coffee-country roads and an optional Dray Nur waterfall stop.', 'Một ngày quanh Buôn Ma Thuột qua vùng trồng cà phê, có thể ghé thác Dray Nur.'],
    legs: [
      [['Buon Ma Thuot → Dray Nur area → Buon Ma Thuot', 'Buôn Ma Thuột → Khu vực thác Dray Nur → Buôn Ma Thuột'], ['Start and finish in the city. Plan the waterfall stop and time for coffee with your guide before setting off.', 'Khởi hành và kết thúc trong thành phố. Thống nhất điểm ghé thác và thời gian thưởng thức cà phê trước khi đi.']],
    ],
  },
];

export function tourName(tour, index) {
  const [en, vi] = tour.destination;
  if (tour.loop) return ['Buon Ma Thuot countryside loop', 'Tour vòng quanh ngoại ô Buôn Ma Thuột'][index];
  return [`Buon Ma Thuot to ${en}`, `Buôn Ma Thuột đi ${vi}`][index];
}
