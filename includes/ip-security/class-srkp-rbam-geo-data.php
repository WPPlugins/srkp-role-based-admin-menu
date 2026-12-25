<?php
/**
 * Reference catalog of ISO 3166-1 countries and major states/cities for
 * Country Blocking, City Blocking, and searchable UI dropdowns.
 *
 * @since      1.1.0
 * @package    Srkp_Role_Based_Admin_Menu
 * @subpackage Srkp_Role_Based_Admin_Menu/includes/ip-security
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Srkp_RBAM_Geo_Data {

	/**
	 * Get all ISO 3166-1 alpha-2 countries sorted alphabetically.
	 *
	 * @return array<string, string> Map of country_code => country_name.
	 */
	public static function get_countries() {
		$countries = array(
			'AF' => 'Afghanistan',
			'AL' => 'Albania',
			'DZ' => 'Algeria',
			'AD' => 'Andorra',
			'AO' => 'Angola',
			'AG' => 'Antigua and Barbuda',
			'AR' => 'Argentina',
			'AM' => 'Armenia',
			'AU' => 'Australia',
			'AT' => 'Austria',
			'AZ' => 'Azerbaijan',
			'BS' => 'Bahamas',
			'BH' => 'Bahrain',
			'BD' => 'Bangladesh',
			'BB' => 'Barbados',
			'BY' => 'Belarus',
			'BE' => 'Belgium',
			'BZ' => 'Belize',
			'BJ' => 'Benin',
			'BT' => 'Bhutan',
			'BO' => 'Bolivia',
			'BA' => 'Bosnia and Herzegovina',
			'BW' => 'Botswana',
			'BR' => 'Brazil',
			'BN' => 'Brunei',
			'BG' => 'Bulgaria',
			'BF' => 'Burkina Faso',
			'BI' => 'Burundi',
			'KH' => 'Cambodia',
			'CM' => 'Cameroon',
			'CA' => 'Canada',
			'CV' => 'Cape Verde',
			'CF' => 'Central African Republic',
			'TD' => 'Chad',
			'CL' => 'Chile',
			'CN' => 'China',
			'CO' => 'Colombia',
			'KM' => 'Comoros',
			'CG' => 'Congo',
			'CD' => 'Congo (DRC)',
			'CR' => 'Costa Rica',
			'CI' => "Cote d'Ivoire",
			'HR' => 'Croatia',
			'CU' => 'Cuba',
			'CY' => 'Cyprus',
			'CZ' => 'Czech Republic',
			'DK' => 'Denmark',
			'DJ' => 'Djibouti',
			'DM' => 'Dominica',
			'DO' => 'Dominican Republic',
			'EC' => 'Ecuador',
			'EG' => 'Egypt',
			'SV' => 'El Salvador',
			'GQ' => 'Equatorial Guinea',
			'ER' => 'Eritrea',
			'EE' => 'Estonia',
			'SZ' => 'Eswatini',
			'ET' => 'Ethiopia',
			'FJ' => 'Fiji',
			'FI' => 'Finland',
			'FR' => 'France',
			'GA' => 'Gabon',
			'GM' => 'Gambia',
			'GE' => 'Georgia',
			'DE' => 'Germany',
			'GH' => 'Ghana',
			'GR' => 'Greece',
			'GD' => 'Grenada',
			'GT' => 'Guatemala',
			'GN' => 'Guinea',
			'GW' => 'Guinea-Bissau',
			'GY' => 'Guyana',
			'HT' => 'Haiti',
			'HN' => 'Honduras',
			'HK' => 'Hong Kong',
			'HU' => 'Hungary',
			'IS' => 'Iceland',
			'IN' => 'India',
			'ID' => 'Indonesia',
			'IR' => 'Iran',
			'IQ' => 'Iraq',
			'IE' => 'Ireland',
			'IL' => 'Israel',
			'IT' => 'Italy',
			'JM' => 'Jamaica',
			'JP' => 'Japan',
			'JO' => 'Jordan',
			'KZ' => 'Kazakhstan',
			'KE' => 'Kenya',
			'KI' => 'Kiribati',
			'KP' => 'Korea (North)',
			'KR' => 'Korea (South)',
			'KW' => 'Kuwait',
			'KG' => 'Kyrgyzstan',
			'LA' => 'Laos',
			'LV' => 'Latvia',
			'LB' => 'Lebanon',
			'LS' => 'Lesotho',
			'LR' => 'Liberia',
			'LY' => 'Libya',
			'LI' => 'Liechtenstein',
			'LT' => 'Lithuania',
			'LU' => 'Luxembourg',
			'MO' => 'Macao',
			'MG' => 'Madagascar',
			'MW' => 'Malawi',
			'MY' => 'Malaysia',
			'MV' => 'Maldives',
			'ML' => 'Mali',
			'MT' => 'Malta',
			'MH' => 'Marshall Islands',
			'MR' => 'Mauritania',
			'MU' => 'Mauritius',
			'MX' => 'Mexico',
			'FM' => 'Micronesia',
			'MD' => 'Moldova',
			'MC' => 'Monaco',
			'MN' => 'Mongolia',
			'ME' => 'Montenegro',
			'MA' => 'Morocco',
			'MZ' => 'Mozambique',
			'MM' => 'Myanmar',
			'NA' => 'Namibia',
			'NR' => 'Nauru',
			'NP' => 'Nepal',
			'NL' => 'Netherlands',
			'NZ' => 'New Zealand',
			'NI' => 'Nicaragua',
			'NE' => 'Niger',
			'NG' => 'Nigeria',
			'MK' => 'North Macedonia',
			'NO' => 'Norway',
			'OM' => 'Oman',
			'PK' => 'Pakistan',
			'PW' => 'Palau',
			'PS' => 'Palestine',
			'PA' => 'Panama',
			'PG' => 'Papua New Guinea',
			'PY' => 'Paraguay',
			'PE' => 'Peru',
			'PH' => 'Philippines',
			'PL' => 'Poland',
			'PT' => 'Portugal',
			'PR' => 'Puerto Rico',
			'QA' => 'Qatar',
			'RO' => 'Romania',
			'RU' => 'Russia',
			'RW' => 'Rwanda',
			'KN' => 'Saint Kitts and Nevis',
			'LC' => 'Saint Lucia',
			'VC' => 'Saint Vincent and the Grenadines',
			'WS' => 'Samoa',
			'SM' => 'San Marino',
			'ST' => 'Sao Tome and Principe',
			'SA' => 'Saudi Arabia',
			'SN' => 'Senegal',
			'RS' => 'Serbia',
			'SC' => 'Seychelles',
			'SL' => 'Sierra Leone',
			'SG' => 'Singapore',
			'SK' => 'Slovakia',
			'SI' => 'Slovenia',
			'SB' => 'Solomon Islands',
			'SO' => 'Somalia',
			'ZA' => 'South Africa',
			'SS' => 'South Sudan',
			'ES' => 'Spain',
			'LK' => 'Sri Lanka',
			'SD' => 'Sudan',
			'SR' => 'Suriname',
			'SE' => 'Sweden',
			'CH' => 'Switzerland',
			'SY' => 'Syria',
			'TW' => 'Taiwan',
			'TJ' => 'Tajikistan',
			'TZ' => 'Tanzania',
			'TH' => 'Thailand',
			'TL' => 'Timor-Leste',
			'TG' => 'Togo',
			'TO' => 'Tonga',
			'TT' => 'Trinidad and Tobago',
			'TN' => 'Tunisia',
			'TR' => 'Turkey',
			'TM' => 'Turkmenistan',
			'TV' => 'Tuvalu',
			'UG' => 'Uganda',
			'UA' => 'Ukraine',
			'AE' => 'United Arab Emirates',
			'GB' => 'United Kingdom',
			'US' => 'United States',
			'UY' => 'Uruguay',
			'UZ' => 'Uzbekistan',
			'VU' => 'Vanuatu',
			'VA' => 'Vatican City',
			'VE' => 'Venezuela',
			'VN' => 'Vietnam',
			'YE' => 'Yemen',
			'ZM' => 'Zambia',
			'ZW' => 'Zimbabwe',
		);

		return apply_filters( 'srkp_rbam_ip_security_countries', $countries );
	}

	/**
	 * Get country name for a 2-letter ISO code.
	 *
	 * @param string $code ISO code.
	 * @return string
	 */
	public static function get_country_name( $code ) {
		$code      = strtoupper( trim( (string) $code ) );
		$countries = self::get_countries();
		return isset( $countries[ $code ] ) ? $countries[ $code ] : $code;
	}

	/**
	 * Get cities grouped by state for a given country code.
	 * Includes comprehensive coverage for major countries and can be extended via filter.
	 *
	 * @param string $country_code 2-letter ISO country code.
	 * @return array<int, array{city: string, state: string}>
	 */
	public static function get_cities_for_country( $country_code ) {
		$code = strtoupper( trim( (string) $country_code ) );

		$catalog = array(
			'IN' => array(
				'Himachal Pradesh'  => array( 'Shimla', 'Dharamshala', 'Manali', 'Solan', 'Mandi', 'Kullu', 'Kangra', 'Hamirpur', 'Bilaspur', 'Chamba', 'Una', 'Nahan', 'Palampur', 'Baddi' ),
				'Delhi'             => array( 'New Delhi', 'Delhi', 'Dwarka', 'Rohini', 'Saket', 'Karol Bagh' ),
				'Maharashtra'       => array( 'Mumbai', 'Pune', 'Nagpur', 'Nashik', 'Thane', 'Aurangabad', 'Solapur', 'Kolhapur', 'Navi Mumbai' ),
				'Karnataka'         => array( 'Bengaluru', 'Mysuru', 'Mangaluru', 'Hubballi', 'Belagavi', 'Udupi', 'Davangere' ),
				'Tamil Nadu'        => array( 'Chennai', 'Coimbatore', 'Madurai', 'Tiruchirappalli', 'Salem', 'Erode', 'Vellore' ),
				'Telangana'         => array( 'Hyderabad', 'Warangal', 'Nizamabad', 'Khammam', 'Karimnagar' ),
				'Gujarat'           => array( 'Ahmedabad', 'Surat', 'Vadodara', 'Rajkot', 'Gandhinagar', 'Bhavnagar', 'Jamnagar' ),
				'Rajasthan'         => array( 'Jaipur', 'Jodhpur', 'Udaipur', 'Kota', 'Ajmer', 'Bikaner', 'Alwar' ),
				'Uttar Pradesh'     => array( 'Lucknow', 'Noida', 'Greater Noida', 'Ghaziabad', 'Kanpur', 'Agra', 'Varanasi', 'Prayagraj', 'Meerut' ),
				'Haryana'           => array( 'Gurugram', 'Faridabad', 'Chandigarh', 'Panipat', 'Ambala', 'Karnal', 'Rohtak', 'Hisar', 'Panchkula' ),
				'Punjab'            => array( 'Ludhiana', 'Amritsar', 'Jalandhar', 'Patiala', 'Mohali', 'Bathinda', 'Pathankot' ),
				'Uttarakhand'       => array( 'Dehradun', 'Haridwar', 'Rishikesh', 'Haldwani', 'Nainital', 'Roorkee' ),
				'West Bengal'       => array( 'Kolkata', 'Howrah', 'Siliguri', 'Durgapur', 'Asansol', 'Darjeeling' ),
				'Kerala'            => array( 'Kochi', 'Thiruvananthapuram', 'Kozhikode', 'Thrissur', 'Kollam', 'Alappuzha' ),
				'Madhya Pradesh'    => array( 'Indore', 'Bhopal', 'Gwalior', 'Jabalpur', 'Ujjain' ),
				'Bihar'             => array( 'Patna', 'Gaya', 'Bhagalpur', 'Muzaffarpur', 'Darbhanga' ),
				'Odisha'            => array( 'Bhubaneswar', 'Cuttack', 'Rourkela', 'Puri' ),
				'Assam'             => array( 'Guwahati', 'Silchar', 'Dibrugarh', 'Jorhat' ),
				'Jammu and Kashmir' => array( 'Srinagar', 'Jammu', 'Anantnag', 'Baramulla' ),
				'Goa'               => array( 'Panaji', 'Margao', 'Vasco da Gama', 'Mapusa' ),
				'Chandigarh'        => array( 'Chandigarh' ),
				'Jharkhand'         => array( 'Ranchi', 'Jamshedpur', 'Dhanbad', 'Bokaro' ),
				'Chhattisgarh'      => array( 'Raipur', 'Bhilai', 'Bilaspur' ),
				'Andhra Pradesh'    => array( 'Visakhapatnam', 'Vijayawada', 'Guntur', 'Tirupati', 'Nellore' ),
			),
			'US' => array(
				'California'     => array( 'Los Angeles', 'San Francisco', 'San Diego', 'San Jose', 'Sacramento', 'Oakland', 'Fresno', 'Irvine' ),
				'New York'       => array( 'New York', 'Brooklyn', 'Buffalo', 'Rochester', 'Albany', 'Syracuse' ),
				'Texas'          => array( 'Houston', 'Dallas', 'Austin', 'San Antonio', 'Fort Worth', 'El Paso', 'Plano' ),
				'Florida'        => array( 'Miami', 'Orlando', 'Tampa', 'Jacksonville', 'Fort Lauderdale', 'Tallahassee' ),
				'Illinois'       => array( 'Chicago', 'Aurora', 'Naperville', 'Springfield', 'Peoria' ),
				'Washington'     => array( 'Seattle', 'Bellevue', 'Tacoma', 'Spokane', 'Olympia' ),
				'Massachusetts'  => array( 'Boston', 'Cambridge', 'Worcester', 'Springfield' ),
				'Georgia'        => array( 'Atlanta', 'Savannah', 'Augusta', 'Columbus' ),
				'Colorado'       => array( 'Denver', 'Boulder', 'Colorado Springs', 'Aurora' ),
				'Arizona'        => array( 'Phoenix', 'Tucson', 'Mesa', 'Scottsdale' ),
				'Virginia'       => array( 'Ashburn', 'Arlington', 'Richmond', 'Virginia Beach' ),
				'Pennsylvania'   => array( 'Philadelphia', 'Pittsburgh', 'Harrisburg', 'Allentown' ),
				'Ohio'           => array( 'Columbus', 'Cleveland', 'Cincinnati', 'Toledo' ),
				'Michigan'       => array( 'Detroit', 'Grand Rapids', 'Ann Arbor', 'Lansing' ),
				'New Jersey'     => array( 'Newark', 'Jersey City', 'Princeton', 'Hoboken' ),
				'North Carolina' => array( 'Charlotte', 'Raleigh', 'Durham', 'Greensboro' ),
				'Oregon'         => array( 'Portland', 'Salem', 'Eugene', 'Bend' ),
				'Nevada'         => array( 'Las Vegas', 'Reno', 'Henderson' ),
			),
			'GB' => array(
				'England'          => array( 'London', 'Manchester', 'Birmingham', 'Liverpool', 'Leeds', 'Bristol', 'Sheffield', 'Oxford', 'Cambridge', 'Newcastle', 'Nottingham', 'Brighton', 'Reading', 'Leicester' ),
				'Scotland'         => array( 'Edinburgh', 'Glasgow', 'Aberdeen', 'Dundee', 'Inverness' ),
				'Wales'            => array( 'Cardiff', 'Swansea', 'Newport' ),
				'Northern Ireland' => array( 'Belfast', 'Derry', 'Lisburn' ),
			),
			'CN' => array(
				'Beijing'   => array( 'Beijing' ),
				'Shanghai'  => array( 'Shanghai' ),
				'Guangdong' => array( 'Guangzhou', 'Shenzhen', 'Dongguan', 'Foshan', 'Zhuhai' ),
				'Zhejiang'  => array( 'Hangzhou', 'Ningbo', 'Wenzhou' ),
				'Jiangsu'   => array( 'Nanjing', 'Suzhou', 'Wuxi', 'Changzhou' ),
				'Sichuan'   => array( 'Chengdu', 'Chongqing' ),
				'Hubei'     => array( 'Wuhan' ),
				'Shaanxi'   => array( "Xi'an" ),
				'Shandong'  => array( 'Qingdao', 'Jinan' ),
				'Fujian'    => array( 'Xiamen', 'Fuzhou' ),
				'Tianjin'   => array( 'Tianjin' ),
				'Liaoning'  => array( 'Shenyang', 'Dalian' ),
			),
			'CA' => array(
				'Ontario'          => array( 'Toronto', 'Ottawa', 'Mississauga', 'Hamilton', 'Brampton', 'Waterloo', 'London' ),
				'British Columbia' => array( 'Vancouver', 'Victoria', 'Surrey', 'Burnaby', 'Kelowna' ),
				'Quebec'           => array( 'Montreal', 'Quebec City', 'Laval', 'Gatineau' ),
				'Alberta'          => array( 'Calgary', 'Edmonton', 'Red Deer' ),
				'Manitoba'         => array( 'Winnipeg' ),
				'Nova Scotia'      => array( 'Halifax' ),
			),
			'AU' => array(
				'New South Wales'  => array( 'Sydney', 'Newcastle', 'Wollongong', 'Parramatta' ),
				'Victoria'         => array( 'Melbourne', 'Geelong', 'Ballarat' ),
				'Queensland'       => array( 'Brisbane', 'Gold Coast', 'Cairns', 'Sunshine Coast' ),
				'Western Australia'=> array( 'Perth', 'Fremantle' ),
				'South Australia'  => array( 'Adelaide' ),
				'ACT'              => array( 'Canberra' ),
			),
			'DE' => array(
				'Berlin'                  => array( 'Berlin' ),
				'Bavaria'                 => array( 'Munich', 'Nuremberg', 'Augsburg' ),
				'Hesse'                   => array( 'Frankfurt', 'Wiesbaden', 'Kassel' ),
				'Hamburg'                 => array( 'Hamburg' ),
				'North Rhine-Westphalia'  => array( 'Cologne', 'Dusseldorf', 'Dortmund', 'Essen', 'Bonn' ),
				'Baden-Wurttemberg'       => array( 'Stuttgart', 'Karlsruhe', 'Mannheim', 'Heidelberg' ),
				'Saxony'                  => array( 'Leipzig', 'Dresden' ),
			),
			'FR' => array(
				'Ile-de-France'           => array( 'Paris', 'Versailles', 'Boulogne-Billancourt' ),
				'Auvergne-Rhone-Alpes'    => array( 'Lyon', 'Grenoble', 'Annecy' ),
				'Provence-Alpes-Cote dAzur' => array( 'Marseille', 'Nice', 'Cannes', 'Aix-en-Provence' ),
				'Occitanie'               => array( 'Toulouse', 'Montpellier' ),
				'Nouvelle-Aquitaine'      => array( 'Bordeaux' ),
				'Grand Est'               => array( 'Strasbourg' ),
				'Hauts-de-France'         => array( 'Lille' ),
			),
			'AE' => array(
				'Dubai'     => array( 'Dubai' ),
				'Abu Dhabi' => array( 'Abu Dhabi', 'Al Ain' ),
				'Sharjah'   => array( 'Sharjah' ),
				'Ajman'     => array( 'Ajman' ),
				'Ras Al Khaimah' => array( 'Ras Al Khaimah' ),
			),
			'SG' => array(
				'Central' => array( 'Singapore' ),
			),
			'RU' => array(
				'Moscow'           => array( 'Moscow' ),
				'Saint Petersburg' => array( 'Saint Petersburg' ),
				'Novosibirsk'      => array( 'Novosibirsk' ),
				'Sverdlovsk'       => array( 'Yekaterinburg' ),
				'Tatarstan'        => array( 'Kazan' ),
			),
			'BR' => array(
				'Sao Paulo'      => array( 'Sao Paulo', 'Campinas', 'Santos' ),
				'Rio de Janeiro' => array( 'Rio de Janeiro', 'Niteroi' ),
				'Minas Gerais'   => array( 'Belo Horizonte' ),
				'Federal District' => array( 'Brasilia' ),
				'Parana'         => array( 'Curitiba' ),
			),
			'JP' => array(
				'Tokyo'    => array( 'Tokyo', 'Shibuya', 'Shinjuku' ),
				'Osaka'    => array( 'Osaka', 'Sakai' ),
				'Kanagawa' => array( 'Yokohama', 'Kawasaki' ),
				'Aichi'    => array( 'Nagoya' ),
				'Kyoto'    => array( 'Kyoto' ),
				'Fukuoka'  => array( 'Fukuoka' ),
				'Hokkaido' => array( 'Sapporo' ),
			),
			'NL' => array(
				'North Holland' => array( 'Amsterdam', 'Haarlem' ),
				'South Holland' => array( 'Rotterdam', 'The Hague', 'Delft' ),
				'Utrecht'       => array( 'Utrecht' ),
				'North Brabant' => array( 'Eindhoven' ),
			),
			'PK' => array(
				'Sindh'   => array( 'Karachi', 'Hyderabad' ),
				'Punjab'  => array( 'Lahore', 'Rawalpindi', 'Faisalabad', 'Multan' ),
				'Islamabad' => array( 'Islamabad' ),
				'Khyber Pakhtunkhwa' => array( 'Peshawar' ),
			),
			'BD' => array(
				'Dhaka'      => array( 'Dhaka', 'Gazipur', 'Narayanganj' ),
				'Chittagong' => array( 'Chittagong', "Cox's Bazar" ),
				'Sylhet'     => array( 'Sylhet' ),
				'Rajshahi'   => array( 'Rajshahi' ),
			),
			'NP' => array(
				'Bagmati' => array( 'Kathmandu', 'Lalitpur', 'Bhaktapur' ),
				'Gandaki' => array( 'Pokhara' ),
				'Koshi'   => array( 'Biratnagar' ),
			),
		);

		$rows = array();
		if ( isset( $catalog[ $code ] ) ) {
			foreach ( $catalog[ $code ] as $state => $cities ) {
				foreach ( $cities as $city ) {
					$rows[] = array(
						'city'  => $city,
						'state' => $state,
					);
				}
			}
		}

		/**
		 * Filter available cities for a given country code.
		 *
		 * @param array  $rows Array of ['city' => ..., 'state' => ...].
		 * @param string $code 2-letter ISO country code.
		 */
		$rows = apply_filters( 'srkp_rbam_ip_security_cities', $rows, $code );

		// Sort alphabetically by city name.
		usort(
			$rows,
			function ( $a, $b ) {
				return strcasecmp( $a['city'], $b['city'] );
			}
		);

		return $rows;
	}
}
