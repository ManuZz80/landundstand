<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$releaseVersion = '1.0.0';
$requiredFiles = array (
  'app/Controllers/AdminController.php' => 'e0a6e1469e66a721c0595d5b9442fc4518e4bdb158af40e4a9992efce53870ec',
  'app/Controllers/AdminStandUpdateController.php' => 'c73a27674bf0d6fd04fe9750106f1b0ad7180f555393674d3c33ffcc78718fd0',
  'app/Controllers/AdminVerificationController.php' => '83390f56486d67926edd8f20fe47674ecb04febd3f19aee1ee86f340de05ada5',
  'app/Controllers/ApiController.php' => '501f59a10d80e3caabcc002d79d730340cd5c1052c598a4ce99ec051f9ade922',
  'app/Controllers/ConfirmationController.php' => '9fe1f5855c7f817265d3e2035da61255ff13d44465a3bf28d46fea47b61b310c',
  'app/Controllers/ContactController.php' => 'b53b6871103ee1c41b69e717d72e4ad36c6b68f6d993a1f0b88f490c1797c3ef',
  'app/Controllers/ContentController.php' => 'd66d54f1cefe0727d39ce5ecff67316cb41e6c01420076ecdb1da28ae0b6297a',
  'app/Controllers/FollowerController.php' => '82510431054f8805fd0eb1407d8afea847ec1c68b1d63f5aa513c0032360dc2d',
  'app/Controllers/GeocodingController.php' => '2dafa2c785a3f9b2a239f016ef60285545f3884353fa223a97532f2b9c0a298e',
  'app/Controllers/HomeController.php' => '592c6fca2055abfe1100ec335386718a81f80e7699ddab88627b519d7b881e8e',
  'app/Controllers/LegalController.php' => '2ce1ad53148c000f7f7bb56a13c0539b139448d67a2247f9f028bb318089b00e',
  'app/Controllers/MaterialsController.php' => 'ecd4c1a8e0d3d6d931b8826fc54da8480710d656ee55377a2f16815a3936a79d',
  'app/Controllers/MediaController.php' => '705a5d391328b1a7754b07d1c6045459d27de62ea3df433892e43041683ad00f',
  'app/Controllers/MonetizationController.php' => 'e0c23d534deeb401fc997d68b80b765936d95aa0f46c49d8cd565fd6d3c71163',
  'app/Controllers/OperatorController.php' => '4d73107ebea22d77f71822868db84bd90763fff211c6f2ee8fea202717a855ce',
  'app/Controllers/ProviderController.php' => 'b4ad1cdc002bfd66aff39628fa226ae2f2829b64a1cfa17e34db8aecdfb62ff5',
  'app/Controllers/QrController.php' => '5e4fe940e830dd9286a947868b456739efc92f7b00447be997ba84cb5eac838d',
  'app/Controllers/QrShortlinkController.php' => '9151559de5162f34fc8fe5b5912dc290a409e5fb649fb2625a3f835396311c0e',
  'app/Controllers/ReportController.php' => '46a191b96c9ef86a0898575366c10c9ed3bacd9d11b0f66f8d097717fb5af241',
  'app/Controllers/StandController.php' => '2e120871c1079d302da38ebc97fa7eb0105dc3cf092db300be6a6d16bd9994d1',
  'app/Controllers/StandUpdateController.php' => '097ed77974f5148b6b187912b56011b10c132612cfd37f5038df5ace01210283',
  'app/Controllers/SubmissionController.php' => '10cb835005f9227717f03159318440d614587e261599f200b3a2cc3f9938bf55',
  'app/Controllers/VerificationController.php' => '7eeae1a678589acad6c5ada089823fb52981b3179f749f13787af2c760d30627',
  'app/Repositories/StandRepository.php' => 'cb824ed788600fd3039a063d1c1a120cb09effff81310537a8170cdbfc3f7884',
  'app/Services/AdminDecisionReasonService.php' => 'cf05398228c05427c0f520bcba6b9eec2100939fa07b697f783b747227797a8f',
  'app/Services/AdminStandService.php' => '754ac63e93b11c453e7232ac566e51465acabedf6b1c0d2868d1276a1b877f78',
  'app/Services/AdsService.php' => '820dd63e45420149ab14e2b46c0d5cd3452b7bcd1a2a46c356e816b1248d4e22',
  'app/Services/ConsentService.php' => 'ec6d882a2d694f325e9165ebe771d307c504f3c349341ea55aa9362703671eca',
  'app/Services/CoOperatorService.php' => 'deb280f7c8e93f756775f07d32f50b6945aa60003475e8d56d769644c066ef8e',
  'app/Services/EggPublicationService.php' => '532770f29eaf092c3453b50983f893f448de2afe2764f1116e43f6a7988cba17',
  'app/Services/EmailTemplate.php' => 'eaf41f48f87965e0103b15244ab269e307bcd0f3e56727f955e7004388819abd',
  'app/Services/FollowerService.php' => 'ae2aeb86dae06d01ceca5c54aeb2010ab6cfcaef4ccd2f0317a4b6a223d94eee',
  'app/Services/GeocodingService.php' => 'b997dfadcff386e410b672b7fc3e50ca6123ff54871023b5d5f064f5bea4e6ee',
  'app/Services/GeoService.php' => 'e5c6c3fc0dad0bc69ec48bfb4bec692bdd64ef21cc41c781fd60094bde6f0ebf',
  'app/Services/ImapMailbox.php' => '8f9ea9a1e59e117f33182429643b2cf00dbf1fcff6f24a0147ea343640d8e13b',
  'app/Services/LocationService.php' => '1dac847fce8e8c8abe22f4b7aa8ea202875c329ca400d2551a0a8ca00bc0fd8f',
  'app/Services/Mailer.php' => '6172ce0ece2c5dc18524e5ea3b159cf76ebd3e9acf646312c53909722d8049ef',
  'app/Services/MailRelayService.php' => 'a77992946e2db9520640506d51eb6e8d81f4fc2e5086d5497d8982358e3683dd',
  'app/Services/MimeMessageParser.php' => 'fe62e32329228585194e707cba8d8b23d577f6cfddceb626159f4cb2ef334426',
  'app/Services/NavigationService.php' => '25d0444db11302f774989b12a33c544fd921d6359e895130dc021a2a37a5e9ea',
  'app/Services/OperatorAccessService.php' => 'c44f048a474e686511eb2aff28a110893b3bddebc6cb68d09cb5f5e02eb81840',
  'app/Services/PostalPlaceImporter.php' => '13e2eecbbc3936f79c71ac9164dcf22a7aff20c2734a95467838a96790338d69',
  'app/Services/PrivacyRetentionService.php' => '58358606eda3c9a20c3e8b083ab1fb359ab3074b207b7ebeba9390a4882ad57a',
  'app/Services/QrCodeService.php' => '564629097a12db7660a52be32f5bce778efceb9d8e9229b46dbc2632a06ff243',
  'app/Services/RemovalPurgeService.php' => '9166a99387447b8b20c8eae068c03d96f536f79e21a2930ce7aca7d1e59e7eff',
  'app/Services/SeoService.php' => '49badf778bd386f5bf43e2508ae1b832b9e4ddf3e76d435d1bc0405cc17674d2',
  'app/Services/SitemapService.php' => '49df2320e4f7d33359d794383a525481e426fedf9ab9e5f24e102a226272b11b',
  'app/Services/StandNameService.php' => '49159f3d745423e00d020ab74e450042e032ad7bf46b0470271338d60057d3e1',
  'app/Services/StandSlugService.php' => 'e8c6aabd69ea25988601f672972acdf2404babcc572d7c00f6ce1dd61825b090',
  'app/Services/StandUpdateService.php' => '9426fdd8c09f0430dcf155c4bfbf006d10e89baccf26b6c45b789ad291a9a9b3',
  'app/Services/TurnstileService.php' => '55735615b58388dc13b0b097c2fe478e622226e2d1f1ddaad917025e6367e231',
  'app/Services/UploadService.php' => '985c7180989390be0008bb7cf6865a162e1a1a8ac5ec4a4e44c70a4005adea5f',
  'app/Services/VerificationService.php' => '9efbe10584659c6fe60945568fab7df022a376f29023423ea3ddf0405c22c0e3',
  'app/Services/WebImageService.php' => '945bd25ca15fb87ec8e45039da0dd190aa4759d7626e612bc16dd4f1a820bf06',
  'app/Support/Auth.php' => '274a4ccbdf412343377a61df587fb046f4211ef663b3822a5c1912128861fed8',
  'app/Support/Config.php' => '1cc05ee44ce72ffa727438c059b63069452d58ffc12da7b479ab621d671b0f8e',
  'app/Support/Crypto.php' => '09883478111e6023099bd4bf31a270d1429554fc6d7b1a69f85f2ac61fd5aa84',
  'app/Support/Csrf.php' => 'fce72dc26499aec2c23deb5beb2a6e1f3c0e3618428ba2573ae2e40f0a18fe8d',
  'app/Support/Database.php' => 'df81accff261e81a3566f2585497129a8273ecf2bb6e0beb525133ba04cd2503',
  'app/Support/EmailConfirmation.php' => '8191dc91c734138908cd32e1f2a332e738dea5fa303b21c00dd8e0b9bee4509b',
  'app/Support/Env.php' => '1ce9d5b314fda1be524c57b5311c2ae385188b4efc4f8ba3bcadd6d7f81b56e4',
  'app/Support/functions.php' => '0ffc54fe64b54970d44283bfccbca28ba4868c6b92534b03dd55503413003319',
  'app/Support/OperatorAuth.php' => 'e53a24b8982765a185dfe9b7cfa4ca4252c21efa0214ecdf664768940431b5f3',
  'app/Support/RateLimiter.php' => '6878c3546a72b76e8af73e374a409d676f5c2adaa94e965ebc964d013095feee',
  'app/Support/RequestSizeGuard.php' => '578a961c40f86196477c73e39aef87336f7b0cf196db510837543289a405d7d5',
  'app/Support/View.php' => 'b07a3eefb0e4da12d15098dfb9f6666e803939d71abf8d1a778df24ef6a9c5d0',
  'app/Views/admin/dashboard.php' => '4284c5b0fbbc78bba6b238421adc37a057899f4484e6617d949667df19737d6f',
  'app/Views/admin/login.php' => '0620935de74c914d857ba29090d3fa5981da2e30af1761d3c000ebfd30dd149a',
  'app/Views/admin/monetization.php' => '65257c7915eaa7b75d6fff3b9395db39561b794ed74f47d3357b91cd337f3762',
  'app/Views/admin/stand.php' => '5d82c8a6cfaea575bd9e9a980e960232b951c6d4594db73817f5ba6932e7937b',
  'app/Views/admin/verification.php' => '6949df1d1b9c95a3ea0c3a29e93296c9362db216d32abf829be341eab0885f5b',
  'app/Views/admin/verifications.php' => 'ee30dec41a14807c611381a285c7e028962a97e9ffbf9da73441c19ea065b490',
  'app/Views/confirmation-success.php' => 'f80e3574e212e12144076ad2b14eae37126a4af1e3fcb4e8e76225c49c7cdea9',
  'app/Views/content/about.php' => 'c334317d53fcdbe09d40826f7f1c249a05e679bd46069631ed4c73d9938c081f',
  'app/Views/content/contact.php' => '6cee74b6c96e0626ccea5348ffe69a76062e656276aa5817d9fd8268a7cc558b',
  'app/Views/content/faq.php' => '7d8f48cf0e1f882e118fcccb49b2f49b9f94b4a0a18936884cbf7e10a9313c75',
  'app/Views/errors/404.php' => '892b04887c326b281609f982150e68c23f3f3139ae52bacf87ad99b26982b70b',
  'app/Views/errors/message.php' => '35c3056ffe54597f67fbf4cd7ccfce2cf8247bc05511c7dc4f98dd62ad91bde3',
  'app/Views/follower-confirm.php' => 'ac9683bd7f6bffa69d86e4973701676ded12c5eea5deec0ce207c3fdc0b47100',
  'app/Views/follower-result.php' => '1fb71ae30d15e69ec7e72c0de0041f481f0edf205c2270c4be25046261a9b9b1',
  'app/Views/follower-unsubscribe.php' => '641ec4b5bd3f7a2962991957a5aa7b8d08f29b962606899e66721e72370cd5f7',
  'app/Views/home.php' => '715ad68ab673fde89de7e07f2cccc242ccb612bb6f9bae0b752e850fab18d58c',
  'app/Views/layout.php' => 'a12fe8d6b355a9e1a1046bf897cd6d9be3d3dc4da5b5847ec6edbda610d29452',
  'app/Views/legal/eggs.php' => '0634e36bc679a9d680cec14a38b59d5837844291a38a050e824cef3a2430859b',
  'app/Views/legal/food-hygiene.php' => '823ac4bb84dcaed2474efde0103a88e1cad289ff2d4e368f771a7e1f2d38de00',
  'app/Views/legal/imprint.php' => '3f0814529edbf450fca3d636d2eb5ff0ed227880d97d00ad06315f9f3986379c',
  'app/Views/legal/location.php' => '90212476193f46f76f7cea3b8611b9ef5d592a6ac4b321e8c0042f406c8260c4',
  'app/Views/legal/operator-notes.php' => '4ca1ff8b638d8fa973724d5f3caf1c9590ca05a4c2e3b74a6893667c2edd3c1c',
  'app/Views/legal/overview.php' => 'b9312759d24d329d89812f65d33e8b759c84930b8e45841b1773e0a0e0a2489e',
  'app/Views/legal/placeholder.php' => 'db26494ecb7cf14ccde0e71e2b17eb68812a1463c300f15df65b1dfb4f734ce9',
  'app/Views/legal/privacy-full.php' => '07267e4fdea81ca84bd7bf0ffb0781960f3e083ef667360680d1aebd5c1242b0',
  'app/Views/legal/privacy.php' => '8128ba8cea3099cb5c5df21ce8322d1fcf8e6ed971cbccd8ec009f0e9c3483ba',
  'app/Views/legal/private-stands.php' => '9de23f7784c0cdcba9c6f2de0d274f7e3c8b62c3465449d8253b9e72c59d2c44',
  'app/Views/legal/terms.php' => '3601be9717bb8953a540376d89a44eede8ee2840e512142321f5c9c27de7cd75',
  'app/Views/materials.php' => '1a395c32b2956322c823027c8512d4e3836de145616af005fbbfd08928ea4462',
  'app/Views/operator/dashboard.php' => '85b8634715a993a65bab59e34c0cfb7fe4fa64a7997daebbd668aecb015cd2a2',
  'app/Views/operator/invitation-success.php' => '1cbc9ce874823a578f68b8e1edcb1bbe1ac0b1f89ecf5fd08846d9096bb73088',
  'app/Views/operator/invitation.php' => '6150978feaa2f256319db451816fd46fa69021acedbf1deec51c81d5d54a516e',
  'app/Views/operator/login.php' => '10f53876b31a9c79b951c9bd57049fc551ec76934e881a23a20fc27e718ebd66',
  'app/Views/operator/magic-confirm.php' => 'f871d91adb76686dfe6e60c33db22a4eaf5abfebbc7e44109bd571adaad1ea05',
  'app/Views/operator/request-access.php' => '9b09b989d6979669ba0dd75835a880aa28449017f3876705358213d3870d03a2',
  'app/Views/operator/set-secret.php' => '4761c6f81b9b87d77e96f4bd1de9db8a76aa42422cf861681f35361e095a606d',
  'app/Views/partials/breadcrumbs.php' => 'ef2e88fe654fd4350e7f7affad7c8e239a27a1e04956985cfba9e642143e482d',
  'app/Views/partials/header.php' => '13acb7f1601491ee6cbff5e2e8c0f54be40c1733e5c3a6302208e77152994666',
  'app/Views/providers.php' => '5b78457044e5728ea7ef23c14369acbbafc8a1fc23b733d885b6632dd6980c01',
  'app/Views/stand-detail.php' => '465e978a13a43d23ba233cec493cfb9323cf2b2baeb5abb46d30359331114df7',
  'app/Views/stand-update-confirmed.php' => '96f38bcfc192e5addec7bc12873931177a5d196bdeaf3b68448afa23c536d1de',
  'app/Views/stand-update-form.php' => '510c1440e896a4922ceea0abf0a0d1d0da1b5a8d9f278427f384930ebb0a0142',
  'app/Views/submission-form.php' => '0fbe282b091af25f490c2f6b9c905a3c6c740887cb2230ba6516341724c089b3',
  'app/Views/submission-success.php' => '1ee5100c82edad6a71b9e018256f02ec5c96351e3d8ac7feb99ac53cbbc82c65',
  'app/Views/verification/request.php' => '38728a2a0e4483f609f7f6ca855e282e953ac6e792ba113e3b70e0b515cdc024',
  'app/Views/verification/success.php' => '5bd1339cd6d61b825c91e0443858ee572380fce952b589102e06c0efdc5232c8',
  'app/Views/verification/upload.php' => '4d9a2b9005c25140819772a2ee676827ab3073b22810a78f75d1aa9bd8aed102',
  'bin/process-mail-relay.php' => '5d86a81c7d30b9e482c85e845c04b7f12df8bd5ca32591168b9cf74bc9451f4c',
  'bin/process-notification-queue.php' => 'e0ed71de5152e417a1bbedb4884f3bb0ddc088a79e6a697fd1b382ac8528b425',
  'bin/purge-privacy-data.php' => 'c602e9e5a322fa7a0ff8867ddc4fae73b820a5215c205f8b7514ade66161784a',
  'bin/purge-removed-stands.php' => '78952f34511e3a44dae3d2f6499136fcf9802c89a738b4ad12aa469705af08d2',
  'bin/purge-verification-proofs.php' => '4238a289366394ca72a710b803e0be5877734bb2173a0c19a7fe69aa0b75a04c',
  'bootstrap.php' => '102546b017a8bd680ad5a2d737ce73becda8676c45fbef09e34a84fc4beb37aa',
  'config/branding.php' => 'e619bace0291f53b63809b9d0aa06e52e3ab74f1874298edddf21875c40aa75b',
  'config/geocoding.php' => '6c2da188f169af43a45bcf09552b6e18b80bd7167adc3e68958a53e8638fc655',
  'config/qr_shortlinks.php' => '7ed352b36669dea3c669a0329633927a622f22bb279b420e05f530fe4b02c749',
  'public/.htaccess' => 'b34606d2685f9b30a535a39916bf98db9403e498f26b997e05863e43c85d3f96',
  'public/.user.ini' => 'a1d6887c09e3e7a24b85158f982fe0814fb60c22f74950a7e5de7d050dac7b61',
  'public/assets/brand/favicon-48.png' => 'a240f4ab6e8096f3ee14c2f0bfcd0f2b23d43309ec6400a9d50af9af85caf02b',
  'public/assets/brand/favicon-192.png' => '2e9fa6ebc62bb9fa40e7f4ed60f685dfc04676c4d1426581e4bc9e12436fac8b',
  'public/assets/brand/favicon-512.png' => 'cf63d02e1ad387d1cea109904b0969dfa046db165d3917ef34af3455c9bc3f29',
  'public/assets/brand/favicon.ico' => '454803c94c37d75f76c9219b38cb17957c47511476f9296df2f5cb18594b9fa8',
  'public/assets/brand/favicon.svg' => '3600ec4d5f1291395808bd1953ec135a661360b34292aebf5d13dfdab935ec47',
  'public/assets/brand/logo-auf-dunkel.svg' => '543bb62504eac973aed75d7965ba3179e80ae2c55f5a5f4973728f3151e8a9fd',
  'public/assets/brand/logo-horizontal.svg' => 'e52440f5dd4983fbce5bd433b3b820ff9bf07dc1d432a97b1981428985d827a7',
  'public/assets/brand/logo-kompakt.svg' => 'f3456fb06ffbe977d25f0e7d46b4ccf0b9cd14cba30029d0c0e63232b816c4c1',
  'public/assets/brand/marke-farbig.svg' => '9bee657d4d341eedd07522c7409e826a6a32f0e270adce28b62651272911cccc',
  'public/assets/brand/social-vorlage-1200x630.png' => 'a98c0301b134daf1312386709231e18f0d47a0c0c74e9f147e69a1d1aebf3d9a',
  'public/assets/css/app.css' => '03e3cc93d1da1b2bf5b7063bf285e704702ded86ebefdce52d4e4669c2d8e474',
  'public/assets/data/brandenburg-boundary.geojson' => 'f0422b680feee76ff6498a8bc36ec37374098c247f3631712587bebe874ed74a',
  'public/assets/js/admin.js' => '20e3e94ced66b2b1d7fd283516dd6e0764b30bfcb87bc9ad6ada03bc28b13bd1',
  'public/assets/js/ads.js' => '0ebde3ce9a626cf7284425dd2608e8069cb4b2a4213229b976db65ab25d0c886',
  'public/assets/js/app.js' => 'effcebf464794aa4c6430b1005c0f89f7757cabce1e6163031ea4651e84b3390',
  'public/assets/js/consent.js' => '6273040ffe092f062d246020886b040cd3064d6a286cef1ba960349fd2818858',
  'public/assets/js/email-confirmation.js' => 'dfbe29e73c929e12168913bea686112df305ef0e9ddaaa664bbbbfb60537a2c3',
  'public/assets/js/navigation.js' => 'd5555b2b9982157363d44f013952079ccdee01b9a946c6fb104cb723e8635da7',
  'public/assets/js/operator-dashboard.js' => 'c65d2ce2285946e483e7494cc16e601948706577b41084deb11ed30a418f6098',
  'public/assets/js/report.js' => 'ae600af22b29fc02ad9864c459820d6fd59ee612147a112b8ee2f333362a4700',
  'public/assets/js/stand-detail-map.js' => '9baaf5613b0b41b9a5d405781e830934f628d9af933a5143f4e107fdc3d01fd1',
  'public/assets/js/stand-update.js' => '2164c48dd9de37fc456e6c861e21d023d001de3f5038f5d4bde7dca36964b7e2',
  'public/assets/js/submission.js' => '2b34b94873e4c81abd649d1d8d5d3fdec9fe474015db2dffcd2131f8f5e147fc',
  'public/assets/vendor/maplibre-gl/LICENSE.txt' => 'ee5fc05a0677eaf69601d2c7db0d9ecd6cc27c3abc1d0733bc9ed34707cf8ef2',
  'public/assets/vendor/maplibre-gl/maplibre-gl.css' => '43c1d886b5fdf0aac4e7135bd6f84b823d9f48283a648012665f9be52c01389f',
  'public/assets/vendor/maplibre-gl/maplibre-gl.js' => '06ce45475856ffd058aca70ae9f579adcb52754e501cc8620e9f1c7e544156bd',
  'public/downloads/markenmaterial/01-aufkleber-rund-100mm-DRUCK.png' => '2b075eb14d532462118d7d7b931cb2a42423c33af6ad8e10301afedad6cffc6c',
  'public/downloads/markenmaterial/01-aufkleber-rund-100mm.pdf' => '0f7078f6d45fc31f726978b5c98c9bb86bdd87365a4a4f8396a23787d0fb8860',
  'public/downloads/markenmaterial/02-aufsteller-din-a6.pdf' => '3406d8a74c08d3caabe3f892afd3b9e1b77f2c72d04e5cee35478a1c76f86ee4',
  'public/downloads/markenmaterial/03-flyer-din-a5.pdf' => '1d7b50b8f089add3406666571b22fbe38d890d075febbc40445b9b24ce7820ed',
  'public/downloads/markenmaterial/04-hinweisschild-din-a6-quer.pdf' => 'e097b361ba10bd46220e9ad43ee83071460a3ccc21449f7c71ea6c496437a932',
  'public/downloads/markenmaterial/05-qr-karte-85x55mm.pdf' => '67002bac5540bf77da178bf6411f6c1cc25e1c13f5920415d95a94e8cad5d33f',
  'public/downloads/markenmaterial/06-schild-din-a5.pdf' => '38801ac0922086f55ef39097b8da6ec760a0ae327391c011a40d02a1e379f7bf',
  'public/downloads/markenmaterial/land-und-stand-druckvorlagen-qr-kampagnen.zip' => '3c4a05959babde43e90b5d5bd866b539d4df10637604f00140e4932bbf2d4d38',
  'public/index.php' => '1d286ae550cc2fc799336dca83ea99aac4c2e14b7327694c740cd900a326335d',
  'vendor/autoload.php' => 'f9385fc10b9937300ba5a302cd91b8e55556f897ef5ef414525f425bc03418ef',
  'vendor/bacon/bacon-qr-code/composer.json' => '9717ae6d82f298b024fb15fc5e7088245b8f94712cec088ee50922c7b9ca7462',
  'vendor/bacon/bacon-qr-code/LICENSE' => '973af1db913b076a85e09732c75df802a6b8a61a63701c38f2ce6d471c213260',
  'vendor/bacon/bacon-qr-code/README.md' => '7ce81554c3d49e416960376ddc223d1198f66961aa8323972f3528024f357682',
  'vendor/bacon/bacon-qr-code/src/Common/BitArray.php' => 'b9a71976ddad1bd685220362baaadfd4c082619eddc09e9b5235dad908a3eaf9',
  'vendor/bacon/bacon-qr-code/src/Common/BitMatrix.php' => 'aa3b36d931d6da6ed452b657f8d598b8cc1e4796c685ad1c1d2b989f0d0db6ec',
  'vendor/bacon/bacon-qr-code/src/Common/BitUtils.php' => 'a461d2b3eb45e14b54cba362fb7fbb910bc624d4ae332340a6a5a9644267a354',
  'vendor/bacon/bacon-qr-code/src/Common/CharacterSetEci.php' => 'fd9465a40872699c7fc8ac4dd0ebb40a5a9bd1b7b7618794755cf485b06d9ce4',
  'vendor/bacon/bacon-qr-code/src/Common/EcBlock.php' => '4aad2525cbf8329d9d5029b0d5c57c4edeba44e50b0c5a7d5b7705ae1cad7a4d',
  'vendor/bacon/bacon-qr-code/src/Common/EcBlocks.php' => 'b6c802eb6360b6f97dcd2c5d90036a673678ae9751d28fe6246a7c29a1902bac',
  'vendor/bacon/bacon-qr-code/src/Common/ErrorCorrectionLevel.php' => 'b2d5665585f00612801f02726a8e62575b3c4bd8a6058ef08e71cce123cdddb2',
  'vendor/bacon/bacon-qr-code/src/Common/FormatInformation.php' => '8104bbcee9af16bc3e786b40c8f9d70f24efbeeee7090e9fa55ea3c73a4c8a1f',
  'vendor/bacon/bacon-qr-code/src/Common/Mode.php' => '92f161ed7dacf352f7dda6ed3cc3d43a30cd92879e727b8b0753978904a83a9a',
  'vendor/bacon/bacon-qr-code/src/Common/ReedSolomonCodec.php' => '779785ad583b98b81700b48b95730143a0e6773b14177b826f9eb625e8e67837',
  'vendor/bacon/bacon-qr-code/src/Common/Version.php' => 'a3c97701f474a454c7186f45b9bd3dc1a161efc73ab340aa42b9e8fd94ea0d51',
  'vendor/bacon/bacon-qr-code/src/Encoder/BlockPair.php' => 'c2c03a4e2cf405de61555712c2d6ff039d4b8929783ab2b6dff0a522e81bb333',
  'vendor/bacon/bacon-qr-code/src/Encoder/ByteMatrix.php' => '3565cb4e23da44e769a888d67ca3d5f92abbf6866be5c0d2d1af82e9fd47dcf4',
  'vendor/bacon/bacon-qr-code/src/Encoder/Encoder.php' => '89bb2beba25474ebe196fc0b2d81b8dadeaea4ce008c678a48d8e6e668f74d58',
  'vendor/bacon/bacon-qr-code/src/Encoder/MaskUtil.php' => '23bb47d8120aee32dffbd4854a1d63309baf64ad74c5112759f3c9a9ca9b8851',
  'vendor/bacon/bacon-qr-code/src/Encoder/MatrixUtil.php' => 'c5764dd1f44a57b918646e0039a2a82cedb80959ff23bc536e866e56356cf5da',
  'vendor/bacon/bacon-qr-code/src/Encoder/QrCode.php' => '347fe94c75b0cccc86a38c371cc939072ad30bcc2b8f02872b357670ad75283f',
  'vendor/bacon/bacon-qr-code/src/Exception/ExceptionInterface.php' => 'c834a85c399d71e0a24f3f917f6bbc587d79aed093523ab61d7dab88d14c1fbd',
  'vendor/bacon/bacon-qr-code/src/Exception/InvalidArgumentException.php' => 'ff8d83eee797fecd35bc1735cf1c4484ca3aaaf3504e929834f2f7d9749b55e6',
  'vendor/bacon/bacon-qr-code/src/Exception/OutOfBoundsException.php' => 'c0eeb51ad8b504ce7cac32554ce234d9757335e41fd913d65eca391088de3b91',
  'vendor/bacon/bacon-qr-code/src/Exception/RuntimeException.php' => '8eeb51e804157983990fdfe1e131a17876c56bb3474f8e72b97afae40bcfcb01',
  'vendor/bacon/bacon-qr-code/src/Exception/UnexpectedValueException.php' => 'e8e1c50b55259a6f2080480d045084949b1b8a3638f584a4d83d4a5161bfa15b',
  'vendor/bacon/bacon-qr-code/src/Exception/WriterException.php' => '76f2109c2cbaa518c40f04c4379247391aa277048e7a715a6cd2d982ddeea32a',
  'vendor/bacon/bacon-qr-code/src/Renderer/Color/Alpha.php' => '33bd0ebfaa060b4991f5582f4b006a607719a9339dab61f492fb6b120a1786a9',
  'vendor/bacon/bacon-qr-code/src/Renderer/Color/Cmyk.php' => '6a60d03366eaefb3ee68b6d19a0e31a12d8c89ef3352e5d8f8f25190993f9376',
  'vendor/bacon/bacon-qr-code/src/Renderer/Color/ColorInterface.php' => '6e61824b404db2cd01bf6e0f9e89b9871ec7253d40576ae7159ea637aaaba04d',
  'vendor/bacon/bacon-qr-code/src/Renderer/Color/Gray.php' => 'cf8af193141742cb9fde98361269a9b3c06a0280a88af331bad24cc20279df9b',
  'vendor/bacon/bacon-qr-code/src/Renderer/Color/Rgb.php' => '7f35a334184109c9c173904df68b20efa7988f2578675dbc78a1bc026ec1dc7f',
  'vendor/bacon/bacon-qr-code/src/Renderer/Eye/CompositeEye.php' => '5c88e9a6d2db31a0cb91182cbcb22f824e4be60139ef834bcf5d58191d01935c',
  'vendor/bacon/bacon-qr-code/src/Renderer/Eye/EyeInterface.php' => 'acb3b17678c4f99b9de6c1ce8632431bd773554a4c6ade86c29a52bddf783fa2',
  'vendor/bacon/bacon-qr-code/src/Renderer/Eye/ModuleEye.php' => '44436985af9b5fb3c6f6b57eef60383f22bea2233ad6baac21ea826bbf64ec15',
  'vendor/bacon/bacon-qr-code/src/Renderer/Eye/PointyEye.php' => '3e8a735e0fa473a1a5ac386c9d5866e244c1bcfeeb10f812345173590959c3c4',
  'vendor/bacon/bacon-qr-code/src/Renderer/Eye/SimpleCircleEye.php' => '5eaca1de9a0c3a6642768490a134dd9870702107b01d8a623c8c9cf9cc4aaaca',
  'vendor/bacon/bacon-qr-code/src/Renderer/Eye/SquareEye.php' => 'b4a9d7f48ada373bff0137717dd34524bc82907c6c56ee9501d2709c1e3c4450',
  'vendor/bacon/bacon-qr-code/src/Renderer/GDLibRenderer.php' => '98969481235e2df682491c3c3413c31376453aa01f5fc0acf89f41932dd8a6b5',
  'vendor/bacon/bacon-qr-code/src/Renderer/Image/EpsImageBackEnd.php' => '40ce9982f506daddd6bce63fd16b07a8ca0b4a8d2f2b5e9c60bf07f97fda3fbe',
  'vendor/bacon/bacon-qr-code/src/Renderer/Image/ImageBackEndInterface.php' => 'c9b026d3498ae283fd3f6c255f350835f2c017a6bacd0211b2142893dfd210fa',
  'vendor/bacon/bacon-qr-code/src/Renderer/Image/ImagickImageBackEnd.php' => '6fccfe219064bafe1e91da34c0344bca30bfb93526e45914e6478359a0b3f43a',
  'vendor/bacon/bacon-qr-code/src/Renderer/Image/SvgImageBackEnd.php' => 'defe57ed85c6a8bc6227ab49fcca098428f0420955b1f52efb8de58c75209cd0',
  'vendor/bacon/bacon-qr-code/src/Renderer/Image/TransformationMatrix.php' => '521e20fcaa6c8ce9550705e894205754c2ec76ee0c3329c3df4ca27779019524',
  'vendor/bacon/bacon-qr-code/src/Renderer/ImageRenderer.php' => 'd5badf3f1688171b9d89eb896016a18d5d16e8a073153cf4cfeab56cad9d0766',
  'vendor/bacon/bacon-qr-code/src/Renderer/Module/DotsModule.php' => 'f9b85b0f3f5391c12bc4f93a65e864bec222b3bbb687632a1c2e66d9989a1a69',
  'vendor/bacon/bacon-qr-code/src/Renderer/Module/EdgeIterator/Edge.php' => 'f546451adb0671d2c781957c4fe9c47e150fa7d8f0d8d80d0559633cd830c29a',
  'vendor/bacon/bacon-qr-code/src/Renderer/Module/EdgeIterator/EdgeIterator.php' => 'b04654ecc48e0eb2c0da1a4e57e7098129906cef74cd715a98e59ca8e08840a0',
  'vendor/bacon/bacon-qr-code/src/Renderer/Module/ModuleInterface.php' => 'c643acaf6b2e5ce50194cacf61cff18a3b5d37513ed06e4816074ef989053eb3',
  'vendor/bacon/bacon-qr-code/src/Renderer/Module/RoundnessModule.php' => '84ef74b3e06c025bc144010ab2208d8986de74c683752138b9a6fe151fad50a6',
  'vendor/bacon/bacon-qr-code/src/Renderer/Module/SquareModule.php' => 'f52f335872d741c1adf19c0b1c826a37342dd7739c06ee1a277a6fec883d39a8',
  'vendor/bacon/bacon-qr-code/src/Renderer/Path/Close.php' => '71cc07b11a3567f28e288d49ff75237b8cf72e854b842cd847154802e15075f9',
  'vendor/bacon/bacon-qr-code/src/Renderer/Path/Curve.php' => '7bae782b56b9fb3493484861d10dfa895d4dd89ab40f06872d7c23a89b2d99ef',
  'vendor/bacon/bacon-qr-code/src/Renderer/Path/EllipticArc.php' => '15ced4eaef0219617821f47ea880cf2f08fb51afca9eed7106effa478d4568e7',
  'vendor/bacon/bacon-qr-code/src/Renderer/Path/Line.php' => 'db77e473da6827822d4f914d34218210ca031c50238911d606d58ae426a29910',
  'vendor/bacon/bacon-qr-code/src/Renderer/Path/Move.php' => 'e424dcde680170c40f622b011ba2c6b17585c11007e9ea25f41ba6c2ed51af44',
  'vendor/bacon/bacon-qr-code/src/Renderer/Path/OperationInterface.php' => '0b41de0dadc8d189b3419f357503947f37f6a6951963272fba714dddca204c42',
  'vendor/bacon/bacon-qr-code/src/Renderer/Path/Path.php' => '785d89f9cce10def715e7743fdf8342339538d0b155cdf19dd7739da91361b41',
  'vendor/bacon/bacon-qr-code/src/Renderer/PlainTextRenderer.php' => '89b62d1ad13592f664bec50085cefa4a9980e8caf3c6641545cbab3f69c32944',
  'vendor/bacon/bacon-qr-code/src/Renderer/RendererInterface.php' => '4452c80c1c07d8c0a04e24f9144439d994ea939c8060fb05b723cf590c4406b0',
  'vendor/bacon/bacon-qr-code/src/Renderer/RendererStyle/EyeFill.php' => 'ad2cf08557f5525d6ecb34de99ecc55ec8d89ebeb2a5387c20af157ba8e07552',
  'vendor/bacon/bacon-qr-code/src/Renderer/RendererStyle/Fill.php' => '46d12cf210f4f9921a0542b96895b44e17398e8f3f8e239fbafa6a0ad177ffb1',
  'vendor/bacon/bacon-qr-code/src/Renderer/RendererStyle/Gradient.php' => '2fa4d25ed8cc2be381744858dec1db04c076da72003451577c7cd9cf4df5a43b',
  'vendor/bacon/bacon-qr-code/src/Renderer/RendererStyle/GradientType.php' => '144a098f4f5e2a30b667b337788ad0b1c66bdcb44f5f973d736089bb6e9588d0',
  'vendor/bacon/bacon-qr-code/src/Renderer/RendererStyle/RendererStyle.php' => '76884084da186d5f318f67f7eaf902bd594c2b2f6afaa752c78f46010a480369',
  'vendor/bacon/bacon-qr-code/src/Writer.php' => 'b3f968284dafcb6b010287028eacca7f4e39a7c0d2e7852309596fa9121fbeb0',
  'vendor/composer/autoload_classmap.php' => 'bffdb0bb8f1d12a567d45fb55c6711658f1592eb0464ec65113e9b67b0a469f0',
  'vendor/composer/autoload_namespaces.php' => 'ede505407590638a435137f4e060136f1008de79fc169b3de9793423b0cea38c',
  'vendor/composer/autoload_psr4.php' => 'fb29647bee7c90ca47de020b556a3c1b890374cde4893da06b1e1c521af1ae0d',
  'vendor/composer/autoload_real.php' => '4585e6213f7860d8f4e8700fc6c7d13d34c6e04e384fea2cb859d6a2abd2893f',
  'vendor/composer/autoload_static.php' => '20a46ee9d71f761a1f9b68bed187d9acb6ae6bcea48724f192c538bbf9183a11',
  'vendor/composer/ClassLoader.php' => 'd4b2313e562edf942838ec316d983c1a3459ca67da3e5658e861200b0b3693c2',
  'vendor/composer/installed.json' => '7cff53e7ac1ce084f10548f4bd2a786019cc3f7dda843305efdd18e2820cc7be',
  'vendor/composer/installed.php' => 'e92081066bd91a2395b74b261b0be339759de476423337b35663289dc59aee1c',
  'vendor/composer/InstalledVersions.php' => '1e4525198301d1ed1f87ac3df2a8555a6f139f8df30a703d0b775a61963c96e4',
  'vendor/composer/LICENSE' => 'c8cce4b6b9729f264ffdf9296d505d63432497feeed1f586d1902b942197e024',
  'vendor/composer/platform_check.php' => '55cf8422e2c77e50cd7c0aa287e7d1c29873d7c437a38ffbe20db68ff5506ca4',
  'vendor/dasprid/enum/composer.json' => '806922540285ebc6013d9028bbefbfb3d9ab47260c1138fb0f01e38d9c1ec1df',
  'vendor/dasprid/enum/LICENSE' => '6748d0268a176f839bfa1031724f9ce0963acbdadc71e503c2c3e9b59c8fcd68',
  'vendor/dasprid/enum/README.md' => '1bafc44d59b9d75e95ac0d52c72ca94d9d1129dda2761bf1922f9e235b30bedd',
  'vendor/dasprid/enum/src/AbstractEnum.php' => '1c2d7baa5e2a9c9b9419ee6b1e49e5af35229c51ef9c77c489b087faaa6e0040',
  'vendor/dasprid/enum/src/EnumMap.php' => '449f605b743700e428551a7adcf50898d002a3839524982f27a52224fb456a73',
  'vendor/dasprid/enum/src/Exception/CloneNotSupportedException.php' => 'a3c266842dcbc83fa57a7d4ba7314cd2c4e588d5f7e2734619b343b201f9a08e',
  'vendor/dasprid/enum/src/Exception/ExceptionInterface.php' => '990c3de69010a72dc796c37d27c9ec3df312989e46332d3344e96810255e0359',
  'vendor/dasprid/enum/src/Exception/ExpectationException.php' => '07874b69ba61b438a22a719d7718de7e2f17b1f7126ffbf92f56b5a5d2239d68',
  'vendor/dasprid/enum/src/Exception/IllegalArgumentException.php' => 'f5523323e738118b46c621b04bebea3b779745fc1c4dc4318cc81d69832dbd41',
  'vendor/dasprid/enum/src/Exception/MismatchException.php' => '973256edaee9b540eb63a3901d82b53a4516f5eb2387062c16da29a797f03845',
  'vendor/dasprid/enum/src/Exception/SerializeNotSupportedException.php' => 'd6072d330097ef643df673c5c40c51729a4fdbd0aa197980ba8d8d53efa11ba9',
  'vendor/dasprid/enum/src/Exception/UnserializeNotSupportedException.php' => 'c0b225b1eab0b0cee0f11f473a7ff935697e55ad267a6eca27234585a2963c6e',
  'vendor/dasprid/enum/src/NullValue.php' => 'c2e503fab5e76a21e5e6bf45954780a8759d0c6ae7d13ba09f0a7c3d37b0e838',
  'vendor/endroid/qr-code/assets/open_sans.ttf' => 'e64e508b2aa2880f907e470c4550980ec4c0694d103a43f36150ac3f93189bee',
  'vendor/endroid/qr-code/composer.json' => '26d30e57107ea582aeb88709847844f89b81d4e9b00b64f2c18db02f36aa08a2',
  'vendor/endroid/qr-code/LICENSE' => '27ea9b7210821367f6d8bc4a8f0ab132ad5e29f3334140f8b2295fd2b9bf0016',
  'vendor/endroid/qr-code/README.md' => '10d9e06b0290c3b06ee02f7c5a42b470ddb070fb00e147e322e1ad81a8f35473',
  'vendor/endroid/qr-code/src/Bacon/ErrorCorrectionLevelConverter.php' => 'ca6d06b6be99b630b735ba8b92001c9368f0d3ac706bee2480425cab9824a5b2',
  'vendor/endroid/qr-code/src/Bacon/MatrixFactory.php' => '2509ac44ae79415417f23238a52d39ea84b71db24eba3033391686785ed6983c',
  'vendor/endroid/qr-code/src/Builder/Builder.php' => '5818d138651fce9458e8d3c9ce8bd5396a1b395137d8b5dc23eec7922602bb84',
  'vendor/endroid/qr-code/src/Builder/BuilderInterface.php' => '358391cf6f2323b477b54bc136eb163e26719a89e62b9539de763884d6ba8f6b',
  'vendor/endroid/qr-code/src/Builder/BuilderRegistry.php' => '962e8fe302e96fbc22f84bc9f3b0128e51c606656a00b784990a70f39c37d082',
  'vendor/endroid/qr-code/src/Builder/BuilderRegistryInterface.php' => '96d67eb14868c4df3efb1f4265063d3d47769def43cd2e9c757dcf19229433fb',
  'vendor/endroid/qr-code/src/Color/Color.php' => 'd39e7a4c3cd2d0cb47ee53ee2834845665b0c544f12dd156023dcd0552b92550',
  'vendor/endroid/qr-code/src/Color/ColorInterface.php' => '92915e67187ffe3919ad6f0cd892da6e5a534639a19e11a970d43457c65e0695',
  'vendor/endroid/qr-code/src/Encoding/Encoding.php' => 'b737bb9eba9c811a04c6a403a073c94800d17c470987e50542951a5a0eaf751c',
  'vendor/endroid/qr-code/src/Encoding/EncodingInterface.php' => '5344c1b8492b9a11c53ca3e870c0a2fc94e8a64d1545367dcac433d01c68940f',
  'vendor/endroid/qr-code/src/ErrorCorrectionLevel.php' => 'a9c23bf3633f33ddd4800350e86e0d435f517920861b6c19518b5b8b51d81be0',
  'vendor/endroid/qr-code/src/Exception/BlockSizeTooSmallException.php' => '230b62d4daf4917b6bed824e1f1cc4c8402cb6d74d615e48195faa7cb26871d0',
  'vendor/endroid/qr-code/src/Exception/ValidationException.php' => 'fce876fc77814b33015e317c57d3beca6cfb0adf2bb39232dde1d8cd09984aee',
  'vendor/endroid/qr-code/src/ImageData/LabelImageData.php' => '9903eeeea861fdcdf66acf8cace78414848cdd497eb9d47486074bc66ef1bb7b',
  'vendor/endroid/qr-code/src/ImageData/LogoImageData.php' => 'd52a7f39dd09ceedfbe6c698ce28f6cee6ff422f58cc358661fedc689d095ff9',
  'vendor/endroid/qr-code/src/Label/Font/Font.php' => '11f0c44cea08120925e0c0d61dbc716798b7d04c439393e8474c058724e22a8c',
  'vendor/endroid/qr-code/src/Label/Font/FontInterface.php' => '248ac2e9aaacdc6a41bcd3175935192b8e78b6ebacf6d7ff8cbccd7cb434a863',
  'vendor/endroid/qr-code/src/Label/Font/OpenSans.php' => '246e6fbe087fe608bf943bbe2bd9b463e9b02b221adcb74ada4b3d3cadeb92b4',
  'vendor/endroid/qr-code/src/Label/Label.php' => '1b5a678ec098f14351b596930d895552d50577e822fe0f67090f4303656c1bcf',
  'vendor/endroid/qr-code/src/Label/LabelAlignment.php' => 'f86e9247a34362d6f886dc42e9b146980b8d0a745186369f251f548a88140eb4',
  'vendor/endroid/qr-code/src/Label/LabelInterface.php' => '33f8cf5127f88ee67da801db0c5b175bb07fdce9f54b59a452417eb6064c4fde',
  'vendor/endroid/qr-code/src/Label/Margin/Margin.php' => '4382c46d15c711ce3ecef13478e8a4b2d703a48f72e0d55b4edba085e8afece8',
  'vendor/endroid/qr-code/src/Label/Margin/MarginInterface.php' => '2b8166074990d3c466d27ea6e9f522ce7a775f0b27ca866aed3cb59204c8de1c',
  'vendor/endroid/qr-code/src/Logo/Logo.php' => 'a413c8713e367e362a37d8fdc636763ab9dcc2edd4233e96c79717963f3daf90',
  'vendor/endroid/qr-code/src/Logo/LogoInterface.php' => '65cf3095f8aa822ede80271cefdb898f1a6fe2ef6e6e8313b34a57d7f2234070',
  'vendor/endroid/qr-code/src/Matrix/Matrix.php' => 'e807b3b3983f87f43b06daa9ebfcdef93cef06c166438a546b91c176e29c0bf9',
  'vendor/endroid/qr-code/src/Matrix/MatrixFactoryInterface.php' => '47f355b7e917937fba75282ac2a68fbe12d83e836e5968a7bbd168b8a160142d',
  'vendor/endroid/qr-code/src/Matrix/MatrixInterface.php' => '836fd14fa8716882d54b474cab229534c0b646fe375769e2308a2685740f92b8',
  'vendor/endroid/qr-code/src/QrCode.php' => 'cc90c9aff3f13b794b4270628e5662e18448184920306f8de750119074747b7e',
  'vendor/endroid/qr-code/src/QrCodeInterface.php' => '9385bcd7b9d24ad73f04205dfc72b77006412a59c10ed0325b7db5d9a987f8fd',
  'vendor/endroid/qr-code/src/RoundBlockSizeMode.php' => '6f98e0dbf8cb5f49aa4adc668d3908a8df32b49d62d743dbe7f9fd94c9230182',
  'vendor/endroid/qr-code/src/Writer/AbstractGdWriter.php' => '10a08e0c7c3b3b6bce1091a0111c6f3c25b40014d0e149ad5af37f716e012719',
  'vendor/endroid/qr-code/src/Writer/BinaryWriter.php' => '7c3170d7801b9441ef1211a322b2d28a5579aa88f3d27135c96c9178c371f7ce',
  'vendor/endroid/qr-code/src/Writer/ConsoleWriter.php' => '64598e16a65d15f610b777d40ddaf34eb81a4777bc58d1a7ad32692d1bd2b0c4',
  'vendor/endroid/qr-code/src/Writer/DebugWriter.php' => 'dda43effb5cb32d20774447f7b617f38151dee3301467a5f7825f514a6179788',
  'vendor/endroid/qr-code/src/Writer/EpsWriter.php' => 'b93912b5aba22262e61a27cb8db8e239dcdd650388cdc01e481c1572f1df906b',
  'vendor/endroid/qr-code/src/Writer/GdTrait.php' => 'af0c779b9b59690e557f1f8b448f712f3e737b64c9410c88590562fd785922ac',
  'vendor/endroid/qr-code/src/Writer/GifWriter.php' => '8ab3482cfc347c2d9c1ac3331e68d4fa70d0224429a72f9c932586a47279dfcc',
  'vendor/endroid/qr-code/src/Writer/PdfWriter.php' => 'e84c0ad92c44ca60dbcbcd2da43a19a918441553e98d8d2bef59fd39042a1b82',
  'vendor/endroid/qr-code/src/Writer/PngWriter.php' => '23b0a7ececf55f304bdcb06497dd23c7da7906922b77d277114098f9216afc21',
  'vendor/endroid/qr-code/src/Writer/Result/AbstractResult.php' => 'e83930c59d0ca0f631de3544a77fb7c939e0d54d9cd7761ce01ccfdef9dfce89',
  'vendor/endroid/qr-code/src/Writer/Result/BinaryResult.php' => 'd2f392314a1b45c2dce5c6e8d4dfff735d32c93f45c2f9c667545657ca80f0d3',
  'vendor/endroid/qr-code/src/Writer/Result/ConsoleResult.php' => '4220ebaf075c55b1d1fc0a8d32d89e71bee897041741c8831c555db96ed9595f',
  'vendor/endroid/qr-code/src/Writer/Result/DebugResult.php' => '80c484709b01f8d3e2a54406ec7b8832c1ac3233ca96abe83623de784efaba48',
  'vendor/endroid/qr-code/src/Writer/Result/EpsResult.php' => 'b4e21ffd041a15c9ea9b7479fbb3c954896d04f8f35b0adde7724d172fc5e8fe',
  'vendor/endroid/qr-code/src/Writer/Result/GdResult.php' => '32b52bbebbf719968165ad60596aafcb0b1847ee0170379277a0b71a41d076a1',
  'vendor/endroid/qr-code/src/Writer/Result/GifResult.php' => '8f601e6736f8d9e12a049d8206972fcb96811969c2e23bee5f8b83bc597089c4',
  'vendor/endroid/qr-code/src/Writer/Result/PdfResult.php' => 'f65bdba18ff0bf0583df790afc6aba2f00db1ae1560b70204657da29051adc72',
  'vendor/endroid/qr-code/src/Writer/Result/PngResult.php' => '03fcee6a57fb3049af5ed2e867a4695f470b18580652c689fcbb533d43cbbe3e',
  'vendor/endroid/qr-code/src/Writer/Result/ResultInterface.php' => '55b120349bbaaee27ee5d715a56cf00a8e4f8c226fb7dae3aa67cf17eb183c30',
  'vendor/endroid/qr-code/src/Writer/Result/SvgResult.php' => '8f12f2ee16e98975104ca072c8e6cf06fddc0097d198908e8bd5208e155f28c4',
  'vendor/endroid/qr-code/src/Writer/Result/WebPResult.php' => '4d1ddcb7273f0296925835bf38e4692820d474592951c396a79e3908b848d7db',
  'vendor/endroid/qr-code/src/Writer/SvgWriter.php' => '85b41e6935c3be1b294872c8bd2cf45caf57a483f151f5ee050081bb9b29c7df',
  'vendor/endroid/qr-code/src/Writer/ValidatingWriterInterface.php' => '234822d50e3577a204390a607059963fb66b88b30e8e3e4c498913866b0188f9',
  'vendor/endroid/qr-code/src/Writer/WebPWriter.php' => '90c67efb1ea71e1c018ae6e5a532bd178c6839545c7d9ee3ae27d7c0d42ffa01',
  'vendor/endroid/qr-code/src/Writer/WriterInterface.php' => 'b964f7c711b840453bd427be43a62d6a42d27e025d9a770d8c8af1b173c19447',
);
$expectedRoot = '/home/www/landundstand.de';
$root = realpath($expectedRoot);
$execute = in_array('--execute', $argv, true);
$confirmation = '--confirm=LANDUNDSTAND-' . $releaseVersion . '-BEREINIGEN';
$confirmed = in_array($confirmation, $argv, true);

if ($root === false || str_replace('\\', '/', $root) !== $expectedRoot) {
    fwrite(STDERR, "Der erwartete Webspace-Ordner wurde nicht gefunden.\n");
    exit(1);
}
if (!is_file($root . '/.env') || !is_dir($root . '/storage')) {
    fwrite(STDERR, "Sicherheitsabbruch: .env oder storage/ fehlt im Zielordner.\n");
    exit(1);
}
if ($execute && !$confirmed) {
    fwrite(STDERR, "Die exakte Ausführungsbestätigung fehlt.\n");
    exit(1);
}

$self = realpath(__FILE__);
$selfRelative = $self !== false && cleanupStartsWith(str_replace('\\', '/', $self), $expectedRoot . '/')
    ? substr(str_replace('\\', '/', $self), strlen($expectedRoot) + 1)
    : null;

function cleanupStartsWith($value, $prefix)
{
    return strncmp($value, $prefix, strlen($prefix)) === 0;
}

function cleanupRuntimeFile($relative, $selfRelative)
{
    return $relative === '.env'
        || $relative === 'public/ads.txt'
        || cleanupStartsWith($relative, 'storage/uploads/')
        || cleanupStartsWith($relative, 'storage/private/')
        || cleanupStartsWith($relative, 'public/.well-known/')
        || preg_match('#^config/[^/]+\.local\.env$#', $relative) === 1
        || ($selfRelative !== null && $relative === $selfRelative);
}

function cleanupFiles($root)
{
    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $entry) {
        if (!$entry->isFile() && !$entry->isLink()) continue;
        $relative = str_replace('\\', '/', substr($entry->getPathname(), strlen($root) + 1));
        $files[$relative] = $entry->getPathname();
    }
    ksort($files, SORT_NATURAL | SORT_FLAG_CASE);
    return $files;
}

function cleanupHash($path, $relative)
{
    $textExtensions = ['php', 'js', 'css', 'json', 'svg', 'txt', 'md', 'ini', 'htaccess', 'geojson', 'xml', 'html'];
    if (in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), $textExtensions, true)) {
        $content = (string) file_get_contents($path);
        return hash('sha256', str_replace(["\r\n", "\r"], "\n", $content));
    }
    return hash_file('sha256', $path);
}

function cleanupRemoveFile($path)
{
    $directory = dirname($path);
    clearstatcache(true, $directory);
    $permissions = fileperms($directory);
    if ($permissions === false) return array(false, true);

    $originalMode = $permissions & 07777;
    $permissionsChanged = ($originalMode & 0200) === 0;
    if ($permissionsChanged && !chmod($directory, $originalMode | 0200)) {
        return array(false, true);
    }

    $removed = unlink($path);
    $restored = !$permissionsChanged || chmod($directory, $originalMode);
    clearstatcache(true, $directory);
    return array($removed, $restored);
}

$actualFiles = cleanupFiles($root);
$missing = [];
$changed = [];
foreach ($requiredFiles as $relative => $expectedHash) {
    if (!isset($actualFiles[$relative])) {
        $missing[] = $relative;
        continue;
    }
    if (!hash_equals($expectedHash, cleanupHash($actualFiles[$relative], $relative))) $changed[] = $relative;
}

$additional = [];
$runtimeFiles = [];
foreach ($actualFiles as $relative => $absolute) {
    if (isset($requiredFiles[$relative])) continue;
    if (cleanupRuntimeFile($relative, $selfRelative)) $runtimeFiles[] = $relative;
    else $additional[$relative] = $absolute;
}

echo "Abgleich mit Land & Stand {$releaseVersion}:\n";
echo '- erforderliche Releasedateien: ' . count($requiredFiles) . PHP_EOL;
echo '- fehlende Releasedateien: ' . count($missing) . PHP_EOL;
echo '- inhaltlich abweichende Releasedateien: ' . count($changed) . PHP_EOL;
echo '- zusätzliche zu löschende Dateien: ' . count($additional) . PHP_EOL;
echo '- geschützte Laufzeitdateien: ' . count($runtimeFiles) . PHP_EOL;
echo "- zu löschende Ordner: 0\n";

if ($missing || $changed) {
    fwrite(STDERR, "Abbruch: Der Upload von full/ ist unvollständig oder inhaltlich abweichend. Zuerst full/ vollständig erneut hochladen.\n");
    exit(1);
}
if (!$execute) {
    echo "\nEs wurde nichts gelöscht. Der Releasebestand ist vollständig.\n";
    echo "Zur Bereinigung jetzt ausführen:\nphp webspace-cleanup.php --execute {$confirmation}\n";
    exit(0);
}

$removed = 0;
foreach ($additional as $relative => $absolute) {
    list($fileRemoved, $permissionsRestored) = cleanupRemoveFile($absolute);
    if (!$permissionsRestored) {
        fwrite(STDERR, "Abbruch: Die ursprünglichen Ordnerrechte konnten nicht wiederhergestellt werden: " . dirname($relative) . "\n");
        exit(1);
    }
    if (!$fileRemoved) {
        fwrite(STDERR, "Abbruch: Datei konnte nicht gelöscht werden: {$relative}\n");
        exit(1);
    }
    $removed++;
}

echo "Bereinigung abgeschlossen. Gelöschte zusätzliche Dateien: {$removed}.\n";
echo "Alle Ordner und ihre Rechte blieben unverändert.\n";
if ($selfRelative !== null && is_file(__FILE__) && !unlink(__FILE__)) {
    fwrite(STDERR, "Das Aufräumskript bitte jetzt manuell entfernen.\n");
}
