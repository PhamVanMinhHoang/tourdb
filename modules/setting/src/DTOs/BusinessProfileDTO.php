<?php

namespace Vietiso\Modules\Setting\DTOs;

use Vietiso\Core\ValidatedDTO\ValidatedDTO;
use Vietiso\Core\ValidatedDTO\Rules\Nullable;
use Vietiso\Core\ValidatedDTO\Rules\TypeString;
use Vietiso\Core\ValidatedDTO\Rules\TypeInteger;
use Vietiso\Core\ValidatedDTO\Rules\TypeList;
use Vietiso\Core\ValidatedDTO\Rules\Required;

/**
 * DTO cho Business Profile data
 */
class BusinessProfileDTO extends ValidatedDTO
{
    #[Nullable]
    #[TypeInteger]
    public $id;

    #[Nullable]
    #[TypeInteger]
    public $business_id;

    #[Nullable]
    #[TypeString]
    public $potential_id;

    #[Nullable]
    #[TypeString]
    public $company_id;

    #[Nullable]
    #[TypeString]
    public $campaign_id;

    #[Nullable]
    #[TypeString]
    public $customer_id;

    #[Nullable]
    #[TypeString]
    public $admin_id;

    #[Nullable]
    #[TypeString]
    public $user_id;

    #[Nullable]
    #[TypeString]
    public $user_id_update;

    #[Nullable]
    #[TypeString]
    public $name;

    #[Nullable]
    #[TypeString]
    public $name_slug;

    #[Nullable]
    #[TypeString]
    public $title;

    #[Nullable]
    #[TypeString]
    public $description;

    #[Nullable]
    #[TypeString]
    public $description_en;

    #[Nullable]
    #[TypeString]
    public $companyname;

    #[Nullable]
    #[TypeString]
    public $companyname_slug;

    #[Nullable]
    #[TypeString]
    public $shortened_companyname;

    #[Nullable]
    #[TypeString]
    public $english_name;

    #[Nullable]
    #[TypeString]
    public $brand_name;

    #[Nullable]
    #[TypeString]
    public $business_code;

    #[Nullable]
    #[TypeString]
    public $city_id;

    #[Nullable]
    #[TypeString]
    public $city;

    #[Nullable]
    #[TypeString]
    public $address;

    #[Nullable]
    #[TypeString]
    public $permanent_address;

    #[Nullable]
    #[TypeString]
    public $permanent_residence;

    #[Nullable]
    #[TypeString]
    public $head_office;

    #[Nullable]
    #[TypeString]
    public $business_location;

    #[Nullable]
    #[TypeString]
    public $phone;

    #[Nullable]
    #[TypeString]
    public $contact_phone;

    #[Nullable]
    #[TypeString]
    public $zalo_phone;

    #[Nullable]
    #[TypeString]
    public $email;

    #[Nullable]
    #[TypeString]
    public $contact_email;

    #[Nullable]
    #[TypeString]
    public $website_url;

    #[Nullable]
    #[TypeString]
    public $fax;

    #[Nullable]
    #[TypeString]
    public $position;

    #[Nullable]
    #[TypeString]
    public $position_en;

    #[Nullable]
    #[TypeString]
    public $legal_representation;

    #[Nullable]
    #[TypeString]
    public $founding_date;

    #[Nullable]
    #[TypeString]
    public $business_registration_date;

    #[Nullable]
    #[TypeString]
    public $first_issue_date;

    #[Nullable]
    #[TypeString]
    public $date_of_issue;

    #[Nullable]
    #[TypeString]
    public $date_of_re_issuance;

    #[Nullable]
    #[TypeString]
    public $license_date;

    #[Nullable]
    #[TypeString]
    public $license_number;

    #[Nullable]
    #[TypeString]
    public $decision_number;

    #[Nullable]
    #[TypeString]
    public $decision_number_full;

    #[Nullable]
    #[TypeString]
    public $place_of_issue;

    #[Nullable]
    #[TypeString]
    public $license_file_1;

    #[Nullable]
    #[TypeString]
    public $license_file_2;

    #[Nullable]
    #[TypeString]
    public $license_file_3;

    #[Nullable]
    #[TypeString]
    public $oriented_development;

    #[Nullable]
    #[TypeString]
    public $oriented_development_en;

    #[Nullable]
    #[TypeString]
    public $key_market;

    #[Nullable]
    #[TypeString]
    public $potential_market;

    #[Nullable]
    #[TypeString]
    public $personnel;

    #[Nullable]
    #[TypeString]
    public $title_personnel;

    #[Nullable]
    #[TypeString]
    public $personnel_data;

    #[Nullable]
    #[TypeString]
    public $key_market_data;

    #[Nullable]
    #[TypeString]
    public $potential_market_data;

    #[Nullable]
    #[TypeString]
    public $key_market_display;

    #[Nullable]
    #[TypeString]
    public $potential_market_display;

    #[Nullable]
    #[TypeString]
    public $tms_domain;

    #[Nullable]
    #[TypeString]
    public $tms_token;

    #[Nullable]
    #[TypeString]
    public $connect_token;

    #[Nullable]
    #[TypeString]
    public $link_verify_license;

    #[Nullable]
    #[TypeString]
    public $img_qrcode;

    #[Nullable]
    #[TypeString]
    public $image;

    #[Nullable]
    #[TypeString]
    public $bg_image;

    #[Nullable]
    #[TypeString]
    public $files;

    #[Nullable]
    #[TypeString]
    public $intro;

    #[Nullable]
    #[TypeString]
    public $business_scope;

    #[Nullable]
    #[TypeString]
    public $type_business;

    #[Nullable]
    #[TypeString]
    public $type_business_text;

    #[Nullable]
    #[TypeString]
    public $title_type_business;

    #[Nullable]
    #[TypeString]
    public $title_type_business_sub;

    #[Nullable]
    #[TypeString]
    public $title_type_business_sub_1;

    #[Nullable]
    #[TypeString]
    public $title_type_business_sub_4;

    #[Nullable]
    #[TypeString]
    public $txt_business_type;

    #[Nullable]
    #[TypeString]
    public $type_account;

    #[Nullable]
    #[TypeString]
    public $type_id;

    #[Nullable]
    #[TypeString]
    public $status_id;

    #[Nullable]
    #[TypeString]
    public $faculty_id;

    #[Nullable]
    #[TypeString]
    public $faculty_text;

    #[Nullable]
    #[TypeString]
    public $graduation_year_id;

    #[Nullable]
    #[TypeString]
    public $university;

    #[Nullable]
    #[TypeString]
    public $ethnic_group;

    #[Nullable]
    #[TypeString]
    public $gender;

    #[Nullable]
    #[TypeString]
    public $birthday;

    #[Nullable]
    #[TypeString]
    public $id_number;

    #[Nullable]
    #[TypeString]
    public $star;

    #[Nullable]
    #[TypeString]
    public $priority;

    #[Nullable]
    #[TypeString]
    public $okrs_pid;

    #[Nullable]
    #[TypeString]
    public $class;

    #[Nullable]
    #[TypeString]
    public $branch;

    #[Nullable]
    #[TypeString]
    public $branch_invite_id;

    #[Nullable]
    #[TypeString]
    public $wait_branch_id;

    #[Nullable]
    #[TypeString]
    public $market;

    #[Nullable]
    #[TypeString]
    public $info_price;

    #[Nullable]
    #[TypeString]
    public $infor_event;

    #[Nullable]
    #[TypeString]
    public $join_event;

    #[Nullable]
    #[TypeString]
    public $join_date;

    #[Nullable]
    #[TypeString]
    public $active_date;

    #[Nullable]
    #[TypeString]
    public $active_license;

    #[Nullable]
    #[TypeString]
    public $status_license;

    #[Nullable]
    #[TypeString]
    public $is_active;

    #[Nullable]
    #[TypeString]
    public $is_duplicate;

    #[Nullable]
    #[TypeString]
    public $is_personal;

    #[Nullable]
    #[TypeString]
    public $is_regis_app;

    #[Nullable]
    #[TypeString]
    public $is_trash;

    #[Nullable]
    #[TypeString]
    public $not_send_mail;

    #[Nullable]
    #[TypeString]
    public $foreign_invested;

    #[Nullable]
    #[TypeString]
    public $first_name_char;

    #[Nullable]
    #[TypeString]
    public $slugi;

    #[Nullable]
    #[TypeString]
    public $tags_list;

    #[Nullable]
    #[TypeString]
    public $reg_date;

    #[Nullable]
    #[TypeString]
    public $upd_date;

    #[Nullable]
    #[TypeString]
    public $contact_latest;

    #[Nullable]
    #[TypeString]
    public $contact_role;

    #[Nullable]
    #[TypeString]
    public $country_id;

    #[Nullable]
    #[TypeList]
    public $list_branch_id;

    #[Nullable]
    #[TypeList]
    public $more_information;

    #[Nullable]
    #[TypeList]
    public $social;

    #[Nullable]
    #[TypeList]
    public $type_business_list;

    #[Nullable]
    #[TypeList]
    public $branch_list;

    #[Nullable]
    #[TypeString]
    public $city_list;

    #[Nullable]
    #[TypeList]
    public $association_list;

    #[Nullable]
    #[TypeList]
    public $markets_list;

    #[Nullable]
    #[TypeList]
    public $infor_type_business;

    #[Nullable]
    #[TypeList]
    public $infor_type_business_slash;

    #[Nullable]
    #[TypeList]
    public $business_agent_status;

    #[Nullable]
    #[TypeList]
    public $payment_infor;
}
