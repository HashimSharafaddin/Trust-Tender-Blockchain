<?php

namespace App\Helpers;

class ConfigHelper{


    static function getConditions(){
        return
            [
                // Construction conditions
                [
                    'name' => 'building_height',
                    'major' => 'construction',
                    'field_hint' => 'the requested building height',
                    'field_type' => 'input',
                    'data_type' => 'decimal',
                    'options' => null
                ],
                [
                    'name' => 'floor_count',
                    'major' => 'construction',
                    'field_hint' => 'the requested number of floors',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'foundation_type',
                    'major' => 'construction',
                    'field_hint' => 'the requested foundation type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'slab'],
                        ['name' => 'basement'],
                        ['name' => 'crawl_space'],
                        ['name' => 'pile'],
                    ]
                ],
                [
                    'name' => 'roofing_type',
                    'major' => 'construction',
                    'field_hint' => 'the requested roofing type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'flat'],
                        ['name' => 'pitched'],
                        ['name' => 'gable'],
                        ['name' => 'hip'],
                    ]
                ],
                [
                    'name' => 'completion_time',
                    'major' => 'construction',
                    'field_hint' => 'the requested completion time in months',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'building_area',
                    'major' => 'construction',
                    'field_hint' => 'the requested building area in square meters',
                    'field_type' => 'input',
                    'data_type' => 'decimal',
                    'options' => null
                ],
                [
                    'name' => 'wall_material',
                    'major' => 'construction',
                    'field_hint' => 'the requested wall material',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'concrete'],
                        ['name' => 'brick'],
                        ['name' => 'steel'],
                        ['name' => 'wood'],
                        ['name' => 'stone'],
                    ]
                ],
                [
                    'name' => 'construction_type',
                    'major' => 'construction',
                    'field_hint' => 'the requested construction type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'residential'],
                        ['name' => 'commercial'],
                        ['name' => 'industrial'],
                        ['name' => 'mixed_use'],
                    ]
                ],
                [
                    'name' => 'parking_spaces',
                    'major' => 'construction',
                    'field_hint' => 'the requested number of parking spaces',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'elevator_required',
                    'major' => 'construction',
                    'field_hint' => 'elevator requirement',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'yes'],
                        ['name' => 'no'],
                        ['name' => 'optional'],
                    ]
                ],
                // Software Development conditions
                [
                    'name' => 'programming_languages',
                    'major' => 'software_development',
                    'field_hint' => 'the requested programming languages',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'php'],
                        ['name' => 'javascript'],
                        ['name' => 'python'],
                        ['name' => 'java'],
                        ['name' => 'csharp'],
                        ['name' => 'ruby'],
                        ['name' => 'go'],
                        ['name' => 'rust'],
                    ]
                ],
                [
                    'name' => 'framework',
                    'major' => 'software_development',
                    'field_hint' => 'the requested framework',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'laravel'],
                        ['name' => 'react'],
                        ['name' => 'vue'],
                        ['name' => 'angular'],
                        ['name' => 'django'],
                        ['name' => 'spring'],
                        ['name' => 'express'],
                        ['name' => 'flask'],
                    ]
                ],
                [
                    'name' => 'database_type',
                    'major' => 'software_development',
                    'field_hint' => 'the requested database type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'mysql'],
                        ['name' => 'postgresql'],
                        ['name' => 'mongodb'],
                        ['name' => 'sqlite'],
                        ['name' => 'oracle'],
                        ['name' => 'redis'],
                    ]
                ],
                [
                    'name' => 'deployment_platform',
                    'major' => 'software_development',
                    'field_hint' => 'the requested deployment platform',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'cloud'],
                        ['name' => 'on_premise'],
                        ['name' => 'hybrid'],
                        ['name' => 'serverless'],
                    ]
                ],
                [
                    'name' => 'development_time',
                    'major' => 'software_development',
                    'field_hint' => 'the requested development time in months',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'team_size',
                    'major' => 'software_development',
                    'field_hint' => 'the requested team size',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'api_integration',
                    'major' => 'software_development',
                    'field_hint' => 'API integration requirements',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'rest_api'],
                        ['name' => 'graphql'],
                        ['name' => 'soap'],
                        ['name' => 'grpc'],
                        ['name' => 'none'],
                    ]
                ],
                [
                    'name' => 'testing_required',
                    'major' => 'software_development',
                    'field_hint' => 'testing requirements',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'unit_testing'],
                        ['name' => 'integration_testing'],
                        ['name' => 'e2e_testing'],
                        ['name' => 'performance_testing'],
                    ]
                ],
                [
                    'name' => 'security_level',
                    'major' => 'software_development',
                    'field_hint' => 'the requested security level',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'basic'],
                        ['name' => 'standard'],
                        ['name' => 'high'],
                        ['name' => 'enterprise'],
                    ]
                ],
                // Design conditions
                [
                    'name' => 'design_style',
                    'major' => 'design',
                    'field_hint' => 'the requested design style',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'modern'],
                        ['name' => 'classic'],
                        ['name' => 'minimalist'],
                        ['name' => 'traditional'],
                        ['name' => 'contemporary'],
                        ['name' => 'industrial'],
                    ]
                ],
                [
                    'name' => 'color_scheme',
                    'major' => 'design',
                    'field_hint' => 'the requested color scheme',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'warm'],
                        ['name' => 'cool'],
                        ['name' => 'neutral'],
                        ['name' => 'vibrant'],
                        ['name' => 'pastel'],
                    ]
                ],
                [
                    'name' => 'file_format',
                    'major' => 'design',
                    'field_hint' => 'the requested file format',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'pdf'],
                        ['name' => 'jpg'],
                        ['name' => 'png'],
                        ['name' => 'svg'],
                        ['name' => 'ai'],
                        ['name' => 'psd'],
                        ['name' => 'figma'],
                    ]
                ],
                [
                    'name' => 'resolution',
                    'major' => 'design',
                    'field_hint' => 'the requested resolution',
                    'field_type' => 'input',
                    'data_type' => 'text',
                    'options' => null
                ],
                [
                    'name' => 'design_revisions',
                    'major' => 'design',
                    'field_hint' => 'the requested number of design revisions',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'design_type',
                    'major' => 'design',
                    'field_hint' => 'the requested design type',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'logo'],
                        ['name' => 'branding'],
                        ['name' => 'web_design'],
                        ['name' => 'print_design'],
                        ['name' => 'packaging'],
                    ]
                ],
                [
                    'name' => 'target_audience',
                    'major' => 'design',
                    'field_hint' => 'the requested target audience',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'youth'],
                        ['name' => 'adults'],
                        ['name' => 'seniors'],
                        ['name' => 'corporate'],
                        ['name' => 'general'],
                    ]
                ],
                // Provide Materials conditions
                [
                    'name' => 'material_type',
                    'major' => 'provide_materials',
                    'field_hint' => 'the requested material type',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'cement'],
                        ['name' => 'steel'],
                        ['name' => 'wood'],
                        ['name' => 'plastic'],
                        ['name' => 'glass'],
                        ['name' => 'aluminum'],
                    ]
                ],
                [
                    'name' => 'material_grade',
                    'major' => 'provide_materials',
                    'field_hint' => 'the requested material grade',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'premium'],
                        ['name' => 'standard'],
                        ['name' => 'economy'],
                    ]
                ],
                [
                    'name' => 'quantity',
                    'major' => 'provide_materials',
                    'field_hint' => 'the requested quantity',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'delivery_location',
                    'major' => 'provide_materials',
                    'field_hint' => 'the requested delivery location',
                    'field_type' => 'input',
                    'data_type' => 'text',
                    'options' => null
                ],
                [
                    'name' => 'delivery_time',
                    'major' => 'provide_materials',
                    'field_hint' => 'the requested delivery time in days',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'packaging_type',
                    'major' => 'provide_materials',
                    'field_hint' => 'the requested packaging type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'bulk'],
                        ['name' => 'packaged'],
                        ['name' => 'palletized'],
                        ['name' => 'containerized'],
                    ]
                ],
                // Electrical Works conditions
                [
                    'name' => 'voltage',
                    'major' => 'electrical_works',
                    'field_hint' => 'the requested voltage',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'electrical_standard',
                    'major' => 'electrical_works',
                    'field_hint' => 'the requested electrical standard',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'iec'],
                        ['name' => 'nec'],
                        ['name' => 'bs'],
                        ['name' => 'din'],
                    ]
                ],
                [
                    'name' => 'certification_required',
                    'major' => 'electrical_works',
                    'field_hint' => 'the requested certification',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'iso'],
                        ['name' => 'ce'],
                        ['name' => 'ul'],
                        ['name' => 'iec'],
                    ]
                ],
                [
                    'name' => 'wiring_type',
                    'major' => 'electrical_works',
                    'field_hint' => 'the requested wiring type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'conduit'],
                        ['name' => 'surface'],
                        ['name' => 'underground'],
                        ['name' => 'overhead'],
                    ]
                ],
                [
                    'name' => 'load_capacity',
                    'major' => 'electrical_works',
                    'field_hint' => 'the requested load capacity in amps',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                // Plumbing Works conditions
                [
                    'name' => 'pipe_diameter',
                    'major' => 'plumbing_works',
                    'field_hint' => 'the requested pipe diameter',
                    'field_type' => 'input',
                    'data_type' => 'decimal',
                    'options' => null
                ],
                [
                    'name' => 'pipe_material',
                    'major' => 'plumbing_works',
                    'field_hint' => 'the requested pipe material',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'pvc'],
                        ['name' => 'copper'],
                        ['name' => 'steel'],
                        ['name' => 'pex'],
                        ['name' => 'galvanized'],
                    ]
                ],
                [
                    'name' => 'water_pressure',
                    'major' => 'plumbing_works',
                    'field_hint' => 'the requested water pressure',
                    'field_type' => 'input',
                    'data_type' => 'decimal',
                    'options' => null
                ],
                [
                    'name' => 'fixture_type',
                    'major' => 'plumbing_works',
                    'field_hint' => 'the requested fixture type',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'sink'],
                        ['name' => 'toilet'],
                        ['name' => 'shower'],
                        ['name' => 'bathtub'],
                        ['name' => 'faucet'],
                    ]
                ],
                [
                    'name' => 'water_supply_type',
                    'major' => 'plumbing_works',
                    'field_hint' => 'the requested water supply type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'municipal'],
                        ['name' => 'well'],
                        ['name' => 'tank'],
                        ['name' => 'hybrid'],
                    ]
                ],
                // Mechanical Works / HVAC conditions
                [
                    'name' => 'capacity',
                    'major' => 'mechanical_works',
                    'field_hint' => 'the requested capacity',
                    'field_type' => 'input',
                    'data_type' => 'decimal',
                    'options' => null
                ],
                [
                    'name' => 'unit_type',
                    'major' => 'mechanical_works',
                    'field_hint' => 'the requested unit type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'btu'],
                        ['name' => 'ton'],
                        ['name' => 'kw'],
                        ['name' => 'hp'],
                    ]
                ],
                [
                    'name' => 'warranty_period',
                    'major' => 'mechanical_works',
                    'field_hint' => 'the requested warranty period in years',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'system_type',
                    'major' => 'mechanical_works',
                    'field_hint' => 'the requested system type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'split_system'],
                        ['name' => 'centralized'],
                        ['name' => 'ductless'],
                        ['name' => 'packaged'],
                    ]
                ],
                [
                    'name' => 'energy_efficiency',
                    'major' => 'mechanical_works',
                    'field_hint' => 'the requested energy efficiency rating',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'standard'],
                        ['name' => 'high'],
                        ['name' => 'premium'],
                    ]
                ],
                // IT Services conditions
                [
                    'name' => 'bandwidth',
                    'major' => 'it_services',
                    'field_hint' => 'the requested bandwidth',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'uptime_requirement',
                    'major' => 'it_services',
                    'field_hint' => 'the requested uptime requirement',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => '99_9'],
                        ['name' => '99_95'],
                        ['name' => '99_99'],
                        ['name' => '99_999'],
                    ]
                ],
                [
                    'name' => 'security_level',
                    'major' => 'it_services',
                    'field_hint' => 'the requested security level',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'basic'],
                        ['name' => 'standard'],
                        ['name' => 'advanced'],
                        ['name' => 'enterprise'],
                    ]
                ],
                [
                    'name' => 'support_hours',
                    'major' => 'it_services',
                    'field_hint' => 'the requested support hours',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'business_hours'],
                        ['name' => '24_7'],
                        ['name' => 'extended'],
                        ['name' => 'on_demand'],
                    ]
                ],
                [
                    'name' => 'server_type',
                    'major' => 'it_services',
                    'field_hint' => 'the requested server type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'physical'],
                        ['name' => 'virtual'],
                        ['name' => 'cloud'],
                        ['name' => 'hybrid'],
                    ]
                ],
                [
                    'name' => 'backup_requirement',
                    'major' => 'it_services',
                    'field_hint' => 'backup requirements',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'daily'],
                        ['name' => 'weekly'],
                        ['name' => 'monthly'],
                        ['name' => 'real_time'],
                    ]
                ],
                // Consulting conditions
                [
                    'name' => 'consultation_duration',
                    'major' => 'consulting',
                    'field_hint' => 'the requested consultation duration in hours',
                    'field_type' => 'input',
                    'data_type' => 'number',
                    'options' => null
                ],
                [
                    'name' => 'deliverable_type',
                    'major' => 'consulting',
                    'field_hint' => 'the requested deliverable type',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'report'],
                        ['name' => 'presentation'],
                        ['name' => 'strategy_document'],
                        ['name' => 'implementation_plan'],
                    ]
                ],
                [
                    'name' => 'industry_expertise',
                    'major' => 'consulting',
                    'field_hint' => 'the requested industry expertise',
                    'field_type' => 'dropdown_multi_select',
                    'data_type' => 'drop_down_multi_select',
                    'options' => [
                        ['name' => 'manufacturing'],
                        ['name' => 'healthcare'],
                        ['name' => 'finance'],
                        ['name' => 'retail'],
                        ['name' => 'technology'],
                        ['name' => 'construction'],
                    ]
                ],
                [
                    'name' => 'consultation_type',
                    'major' => 'consulting',
                    'field_hint' => 'the requested consultation type',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'strategy'],
                        ['name' => 'technical'],
                        ['name' => 'management'],
                        ['name' => 'financial'],
                    ]
                ],
                [
                    'name' => 'meeting_frequency',
                    'major' => 'consulting',
                    'field_hint' => 'the requested meeting frequency',
                    'field_type' => 'dropdown',
                    'data_type' => 'drop_down',
                    'options' => [
                        ['name' => 'weekly'],
                        ['name' => 'bi_weekly'],
                        ['name' => 'monthly'],
                        ['name' => 'as_needed'],
                    ]
                ],
            ];


    }



    static function formatConditionsForDisplay($conditionsJson) {
        if (empty($conditionsJson)) {
            return [];
        }

        $conditions = json_decode($conditionsJson, true);
        if (!is_array($conditions)) {
            return [];
        }

        $allConditions = self::getConditions();
        $conditionsMap = [];
        foreach ($allConditions as $cond) {
            $conditionsMap[$cond['name']] = $cond;
        }

        $formattedConditions = [];
        foreach ($conditions as $condition) {
            $conditionName = $condition['name'] ?? '';
            $conditionValue = $condition['value'] ?? '';
            $conditionDescription = $condition['description'] ?? '';

            // Get condition definition
            $conditionDef = $conditionsMap[$conditionName] ?? null;

            // Translate condition name
            $translatedName = translate($conditionName);

            // Format and translate value
            $formattedValue = $conditionValue;
            if ($conditionDef && isset($conditionDef['options']) && is_array($conditionDef['options'])) {
                // This is a dropdown or multi-select field
                if (is_array($conditionValue)) {
                    // Multi-select: translate each option
                    $translatedValues = [];
                    foreach ($conditionValue as $val) {
                        $translatedValues[] = translate($val);
                    }
                    $formattedValue = implode(', ', $translatedValues);
                } else {
                    // Single select: translate the option
                    $formattedValue = translate($conditionValue);
                }
            }

            $formattedConditions[] = [
                'name' => $translatedName,
                'value' => $formattedValue,
                'description' => $conditionDescription
            ];
        }

        return $formattedConditions;
    }
//

//
//in ConfigHelper class make the getConditions list items linked to majors from getMajors() list
//the conditions linked to the major by a major name from getMajors() list
//and the user can not add conditions without selecting a major
//avoid changing the major , if the user had added one condition or more related to the selected major
//add more and more conditions related to the majors list in getMajors()


    static function getMajors(){
        return [
            'construction',
            'software_development',
            'design',
            'provide_materials',
            'electrical_works',
            'plumbing_works',
            'mechanical_works',
            'it_services',
            'consulting',
        ];
    }


    /**
     * Get categories filtered by major
     */
    static function getCategoriesByMajor($major) {
        $categories = self::getCategories();
        return array_filter($categories, function($category) use ($major) {
            return $category['major'] === $major;
        });
    }

    /**
     * Get conditions filtered by major
     */
    static function getConditionsByMajor($major) {
        $conditions = self::getConditions();
        return array_filter($conditions, function($condition) use ($major) {
            return isset($condition['major']) && $condition['major'] === $major;
        });
    }

    /**
     * Get sub categories for a specific category
     */
    static function getSubCategoriesByCategory($categoryName) {
        $categories = self::getCategories();
        foreach ($categories as $category) {
            if ($category['name'] === $categoryName && isset($category['sub_cat'])) {
                return $category['sub_cat'];
            }
        }
        return [];
    }

    static function getCategories(){
        return [
            // Construction categories
            [
                'name' => 'building_construction',
                'major' => 'construction',
                'sub_cat' => [
                    ['name' => 'residential_building'],
                    ['name' => 'commercial_building'],
                    ['name' => 'industrial_building'],
                ]
            ],
            [
                'name' => 'road_construction',
                'major' => 'construction',
                'sub_cat' => [
                    ['name' => 'highway_construction'],
                    ['name' => 'bridge_construction'],
                    ['name' => 'tunnel_construction'],
                ]
            ],
            [
                'name' => 'renovation',
                'major' => 'construction',
                'sub_cat' => [
                    ['name' => 'interior_renovation'],
                    ['name' => 'exterior_renovation'],
                    ['name' => 'structural_renovation'],
                ]
            ],
            // Software Development categories
            [
                'name' => 'web_development',
                'major' => 'software_development',
                'sub_cat' => [
                    ['name' => 'frontend_development'],
                    ['name' => 'backend_development'],
                    ['name' => 'fullstack_development'],
                ]
            ],
            [
                'name' => 'mobile_development',
                'major' => 'software_development',
                'sub_cat' => [
                    ['name' => 'ios_development'],
                    ['name' => 'android_development'],
                    ['name' => 'cross_platform_development'],
                ]
            ],
            [
                'name' => 'software_consulting',
                'major' => 'software_development',
                'sub_cat' => [
                    ['name' => 'architecture_consulting'],
                    ['name' => 'security_consulting'],
                    ['name' => 'performance_optimization'],
                ]
            ],
            // Design categories
            [
                'name' => 'graphic_design',
                'major' => 'design',
                'sub_cat' => [
                    ['name' => 'logo_design'],
                    ['name' => 'branding'],
                    ['name' => 'print_design'],
                ]
            ],
            [
                'name' => 'interior_design',
                'major' => 'design',
                'sub_cat' => [
                    ['name' => 'residential_interior'],
                    ['name' => 'commercial_interior'],
                    ['name' => 'hospitality_design'],
                ]
            ],
            [
                'name' => 'web_design',
                'major' => 'design',
                'sub_cat' => [
                    ['name' => 'ui_design'],
                    ['name' => 'ux_design'],
                    ['name' => 'responsive_design'],
                ]
            ],
            // Provide Materials categories
            [
                'name' => 'building_materials',
                'major' => 'provide_materials',
                'sub_cat' => [
                    ['name' => 'cement_materials'],
                    ['name' => 'steel_materials'],
                    ['name' => 'wood_materials'],
                ]
            ],
            [
                'name' => 'electrical_materials',
                'major' => 'provide_materials',
                'sub_cat' => [
                    ['name' => 'cables_wires'],
                    ['name' => 'electrical_equipment'],
                    ['name' => 'lighting_systems'],
                ]
            ],
            [
                'name' => 'plumbing_materials',
                'major' => 'provide_materials',
                'sub_cat' => [
                    ['name' => 'pipes_fittings'],
                    ['name' => 'plumbing_fixtures'],
                    ['name' => 'water_heating_systems'],
                ]
            ],
            // Electrical Works categories
            [
                'name' => 'electrical_installation',
                'major' => 'electrical_works',
                'sub_cat' => [
                    ['name' => 'residential_electrical'],
                    ['name' => 'commercial_electrical'],
                    ['name' => 'industrial_electrical'],
                ]
            ],
            [
                'name' => 'electrical_maintenance',
                'major' => 'electrical_works',
                'sub_cat' => [
                    ['name' => 'preventive_maintenance'],
                    ['name' => 'emergency_repairs'],
                    ['name' => 'system_upgrades'],
                ]
            ],
            // Plumbing Works categories
            [
                'name' => 'plumbing_installation',
                'major' => 'plumbing_works',
                'sub_cat' => [
                    ['name' => 'water_supply_systems'],
                    ['name' => 'sewage_systems'],
                    ['name' => 'gas_piping'],
                ]
            ],
            [
                'name' => 'plumbing_maintenance',
                'major' => 'plumbing_works',
                'sub_cat' => [
                    ['name' => 'leak_repairs'],
                    ['name' => 'drain_cleaning'],
                    ['name' => 'fixture_installation'],
                ]
            ],
            // Mechanical Works categories
            [
                'name' => 'hvac_systems',
                'major' => 'mechanical_works',
                'sub_cat' => [
                    ['name' => 'air_conditioning'],
                    ['name' => 'heating_systems'],
                    ['name' => 'ventilation_systems'],
                ]
            ],
            [
                'name' => 'mechanical_maintenance',
                'major' => 'mechanical_works',
                'sub_cat' => [
                    ['name' => 'equipment_maintenance'],
                    ['name' => 'system_repairs'],
                    ['name' => 'preventive_services'],
                ]
            ],
            // IT Services categories
            [
                'name' => 'network_services',
                'major' => 'it_services',
                'sub_cat' => [
                    ['name' => 'network_installation'],
                    ['name' => 'network_security'],
                    ['name' => 'network_monitoring'],
                ]
            ],
            [
                'name' => 'it_support',
                'major' => 'it_services',
                'sub_cat' => [
                    ['name' => 'technical_support'],
                    ['name' => 'help_desk'],
                    ['name' => 'system_administration'],
                ]
            ],
            // Consulting categories
            [
                'name' => 'business_consulting',
                'major' => 'consulting',
                'sub_cat' => [
                    ['name' => 'strategy_consulting'],
                    ['name' => 'management_consulting'],
                    ['name' => 'financial_consulting'],
                ]
            ],
            [
                'name' => 'technical_consulting',
                'major' => 'consulting',
                'sub_cat' => [
                    ['name' => 'engineering_consulting'],
                    ['name' => 'it_consulting'],
                    ['name' => 'architecture_consulting'],
                ]
            ],
        ];
    }



}



