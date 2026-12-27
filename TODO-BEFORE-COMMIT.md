# TODO avant de commit

Ce fichier a été généré automatiquement par `make before-commit` le 27-12-2026 à 20h52.

## Liste des problèmes à corriger

### Problèmes de style de code (PSR-12)

- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  395 | WARNING | Line exceeds 200 characters; contains 210 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  537 | WARNING | Line exceeds 200 characters; contains 224 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  27 | WARNING | Line exceeds 200 characters; contains 220 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  296 | WARNING | Line exceeds 200 characters; contains 228 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  135 | WARNING | Line exceeds 200 characters; contains 208 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  89 | WARNING | Line exceeds 200 characters; contains 225 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  30 | WARNING | Line exceeds 200 characters; contains 219 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  63 | WARNING | Line exceeds 200 characters; contains 208 characters
- [ ] FOUND 0 ERRORS AND 1 WARNING AFFECTING 1 LINE
- [ ]  126 | WARNING | Line exceeds 200 characters; contains 205 characters


### Problèmes détectés par PHPStan


#### [Command/CleanRadiogrammeErrorsCommand.php](src/Command/CleanRadiogrammeErrorsCommand.php)

- [ ] [**Ligne 67**](src/Command/CleanRadiogrammeErrorsCommand.php#L67): Cannot cast mixed to int.                                              

- [ ] [**Ligne 110**](src/Command/CleanRadiogrammeErrorsCommand.php#L110): Parameter #2 $errors of method                                         

- [ ] [**Ligne 142**](src/Command/CleanRadiogrammeErrorsCommand.php#L142): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 150**](src/Command/CleanRadiogrammeErrorsCommand.php#L150): Method                                                                 

- [ ] [**Ligne 171**](src/Command/CleanRadiogrammeErrorsCommand.php#L171): Cannot call method format() on DateTimeInterface|null.                 

- [ ] [**Ligne 194**](src/Command/CleanRadiogrammeErrorsCommand.php#L194): Method                                                                 


#### [Command/CreateUserCommand.php](src/Command/CreateUserCommand.php)

- [ ] [**Ligne 49**](src/Command/CreateUserCommand.php#L49): Cannot cast mixed to string.                                           

- [ ] [**Ligne 56**](src/Command/CreateUserCommand.php#L56): Parameter #1 $string of function mb_strlen expects string, mixed       

- [ ] [**Ligne 68**](src/Command/CreateUserCommand.php#L68): Parameter #1 $nom of method App\Entity\User::setNom() expects          

- [ ] [**Ligne 69**](src/Command/CreateUserCommand.php#L69): Cannot cast mixed to string.                                           

- [ ] [**Ligne 70**](src/Command/CreateUserCommand.php#L70): Parameter #1 $sites of method App\Entity\User::setSites() expects      

- [ ] [**Ligne 71**](src/Command/CreateUserCommand.php#L71): Parameter #2 $plainPassword of method                                  

- [ ] [**Ligne 76**](src/Command/CreateUserCommand.php#L76): Call to an undefined method Doctrine\ORM\EntityRepository<App\Entity\  

- [ ] [**Ligne 77**](src/Command/CreateUserCommand.php#L77): Argument of an invalid type mixed supplied for foreach, only           

- [ ] [**Ligne 78**](src/Command/CreateUserCommand.php#L78): Cannot call method setResponsable() on mixed.                          

- [ ] [**Ligne 80**](src/Command/CreateUserCommand.php#L80): Cannot call method getCampagne() on mixed.                             

- [ ] [**Ligne 80**](src/Command/CreateUserCommand.php#L80): Cannot call method getSite() on mixed.                                 

- [ ] [**Ligne 80**](src/Command/CreateUserCommand.php#L80): Parameter #1 $site of method App\Entity\User::addSite() expects        


#### [Command/ExportRadiogrammeErrorsCommand.php](src/Command/ExportRadiogrammeErrorsCommand.php)

- [ ] [**Ligne 61**](src/Command/ExportRadiogrammeErrorsCommand.php#L61): Parameter #1 $path of function dirname expects string, mixed given.    

- [ ] [**Ligne 68**](src/Command/ExportRadiogrammeErrorsCommand.php#L68): Parameter #1 $errorType of method                                      

- [ ] [**Ligne 69**](src/Command/ExportRadiogrammeErrorsCommand.php#L69): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 81**](src/Command/ExportRadiogrammeErrorsCommand.php#L81): Parameter #1 $path of static method                                    

- [ ] [**Ligne 158**](src/Command/ExportRadiogrammeErrorsCommand.php#L158): Parameter #3 ...$values of function sprintf expects                    


#### [Command/ImportRadiogrammesCommand.php](src/Command/ImportRadiogrammesCommand.php)

- [ ] [**Ligne 51**](src/Command/ImportRadiogrammesCommand.php#L51): Cannot cast mixed to string.                                          

- [ ] [**Ligne 71**](src/Command/ImportRadiogrammesCommand.php#L71): Binary operation "." between 'datas/' and mixed results in an error.  

- [ ] [**Ligne 73**](src/Command/ImportRadiogrammesCommand.php#L73): Part $filename (mixed) of encapsed string cannot be cast to string.   

- [ ] [**Ligne 76**](src/Command/ImportRadiogrammesCommand.php#L76): Parameter #2 $subject of function preg_match expects string, mixed    

- [ ] [**Ligne 77**](src/Command/ImportRadiogrammesCommand.php#L77): Parameter #1 $string of function md5 expects string, mixed given.     

- [ ] [**Ligne 81**](src/Command/ImportRadiogrammesCommand.php#L81): Part $filename (mixed) of encapsed string cannot be cast to string.   

- [ ] [**Ligne 86**](src/Command/ImportRadiogrammesCommand.php#L86): Part $filename (mixed) of encapsed string cannot be cast to string.   

- [ ] [**Ligne 118**](src/Command/ImportRadiogrammesCommand.php#L118): Cannot call method getFilename() on mixed.                            

- [ ] [**Ligne 118**](src/Command/ImportRadiogrammesCommand.php#L118): Cannot call method isFile() on mixed.                                 

- [ ] [**Ligne 118**](src/Command/ImportRadiogrammesCommand.php#L118): Parameter #2 $subject of function preg_match expects string, mixed    

- [ ] [**Ligne 119**](src/Command/ImportRadiogrammesCommand.php#L119): Cannot call method getPathname() on mixed.                            

- [ ] [**Ligne 119**](src/Command/ImportRadiogrammesCommand.php#L119): Parameter #1 $string of function substr expects string, mixed given.  

- [ ] [**Ligne 147**](src/Command/ImportRadiogrammesCommand.php#L147): Cannot cast mixed to string.                                          


#### [Controller/AccesController.php](src/Controller/AccesController.php)

- [ ] [**Ligne 48**](src/Controller/AccesController.php#L48): Parameter #1 $array of function array_flip expects array<int|string>,  

- [ ] [**Ligne 49**](src/Controller/AccesController.php#L49): Parameter #1 $array of function array_flip expects array<int|string>,  

- [ ] [**Ligne 82**](src/Controller/AccesController.php#L82): Call to an undefined method Doctrine\ORM\EntityRepository<App\Entity\  

- [ ] [**Ligne 83**](src/Controller/AccesController.php#L83): Argument of an invalid type mixed supplied for foreach, only           

- [ ] [**Ligne 84**](src/Controller/AccesController.php#L84): Cannot call method setResponsable() on mixed.                          

- [ ] [**Ligne 86**](src/Controller/AccesController.php#L86): Cannot call method getCampagne() on mixed.                             

- [ ] [**Ligne 86**](src/Controller/AccesController.php#L86): Cannot call method getSite() on mixed.                                 

- [ ] [**Ligne 86**](src/Controller/AccesController.php#L86): Parameter #1 $site of method App\Entity\User::addSite() expects        

- [ ] [**Ligne 241**](src/Controller/AccesController.php#L241): Cannot cast mixed to string.                                           

- [ ] [**Ligne 269**](src/Controller/AccesController.php#L269): Parameter #1 $callback of function array_map expects                   


#### [Controller/BoiteController.php](src/Controller/BoiteController.php)

- [ ] [**Ligne 129**](src/Controller/BoiteController.php#L129): Parameter #1 $traversee of method                                     

- [ ] [**Ligne 214**](src/Controller/BoiteController.php#L214): Cannot call method getNom() on App\Entity\Campagne|null.              

- [ ] [**Ligne 288**](src/Controller/BoiteController.php#L288): Parameter #1 $createdBy of method App\Entity\Emprunt::setCreatedBy()  


#### [Controller/CampagneController.php](src/Controller/CampagneController.php)

- [ ] [**Ligne 55**](src/Controller/CampagneController.php#L55): Cannot call method getId() on App\Entity\Campagne|null.                

- [ ] [**Ligne 56**](src/Controller/CampagneController.php#L56): Cannot call method getId() on App\Entity\Campagne|null.                

- [ ] [**Ligne 74**](src/Controller/CampagneController.php#L74): Parameter #1 $createdBy of method App\Entity\Campagne::setCreatedBy()  

- [ ] [**Ligne 235**](src/Controller/CampagneController.php#L235): Cannot call method getId() on App\Entity\Radiogramme|null.             

- [ ] [**Ligne 264**](src/Controller/CampagneController.php#L264): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 273**](src/Controller/CampagneController.php#L273): Cannot call method getId() on App\Entity\Radiogramme|null.             

- [ ] [**Ligne 317**](src/Controller/CampagneController.php#L317): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 415**](src/Controller/CampagneController.php#L415): Parameter #1 $createdBy of method App\Entity\Emprunt::setCreatedBy()   

- [ ] [**Ligne 559**](src/Controller/CampagneController.php#L559): Cannot call method getId() on App\Entity\Radiogramme|null.             

- [ ] [**Ligne 592**](src/Controller/CampagneController.php#L592): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 598**](src/Controller/CampagneController.php#L598): Cannot call method getBoite() on App\Entity\Radiogramme|null.          

- [ ] [**Ligne 623**](src/Controller/CampagneController.php#L623): Method App\Controller\CampagneController::lotsDesSoudures() should     


#### [Controller/HomeController.php](src/Controller/HomeController.php)

- [ ] [**Ligne 36**](src/Controller/HomeController.php#L36): Cannot call method getId() on App\Entity\Campagne|null.      

- [ ] [**Ligne 37**](src/Controller/HomeController.php#L37): Cannot call method getId() on App\Entity\Campagne|null.      

- [ ] [**Ligne 49**](src/Controller/HomeController.php#L49): Cannot call method getStatut() on App\Entity\Campagne|null.  


#### [Controller/ImportController.php](src/Controller/ImportController.php)

- [ ] [**Ligne 68**](src/Controller/ImportController.php#L68): Cannot cast mixed to int.                                              

- [ ] [**Ligne 109**](src/Controller/ImportController.php#L109): Cannot access offset 'rejetees' on mixed.                              

- [ ] [**Ligne 110**](src/Controller/ImportController.php#L110): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 156**](src/Controller/ImportController.php#L156): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 157**](src/Controller/ImportController.php#L157): Parameter #1 $site of method App\Services\SiteScope::autorise()        

- [ ] [**Ligne 171**](src/Controller/ImportController.php#L171): Parameter #2 $site of method                                           

- [ ] [**Ligne 193**](src/Controller/ImportController.php#L193): Parameter #1 $site of method App\Services\SiteScope::verifier()        

- [ ] [**Ligne 206**](src/Controller/ImportController.php#L206): Parameter #1 $site of method App\Services\SiteScope::verifier()        

- [ ] [**Ligne 214**](src/Controller/ImportController.php#L214): Parameter #2 $site of method                                           

- [ ] [**Ligne 229**](src/Controller/ImportController.php#L229): Parameter #3 ...$values of function sprintf expects                    

- [ ] [**Ligne 231**](src/Controller/ImportController.php#L231): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 240**](src/Controller/ImportController.php#L240): Parameter #1 $site of method App\Services\SiteScope::verifier()        

- [ ] [**Ligne 253**](src/Controller/ImportController.php#L253): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 254**](src/Controller/ImportController.php#L254): Parameter #1 $site of method App\Services\SiteScope::autorise()        

- [ ] [**Ligne 303**](src/Controller/ImportController.php#L303): Parameter #1 $site of method App\Services\SiteScope::verifier()        

- [ ] [**Ligne 317**](src/Controller/ImportController.php#L317): Parameter #1 $site of method App\Services\SiteScope::verifier()        

- [ ] [**Ligne 328**](src/Controller/ImportController.php#L328): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 339**](src/Controller/ImportController.php#L339): Parameter #1 $site of method App\Services\SiteScope::verifier()        

- [ ] [**Ligne 342**](src/Controller/ImportController.php#L342): Parameter #3 $subject of function preg_replace expects array<float|in  


#### [Controller/LotController.php](src/Controller/LotController.php)

- [ ] [**Ligne 52**](src/Controller/LotController.php#L52): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 67**](src/Controller/LotController.php#L67): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 77**](src/Controller/LotController.php#L77): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 86**](src/Controller/LotController.php#L86): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 94**](src/Controller/LotController.php#L94): Cannot call method getId() on App\Entity\Campagne|null.                

- [ ] [**Ligne 112**](src/Controller/LotController.php#L112): Cannot call method format() on DateTimeImmutable|null.                 

- [ ] [**Ligne 158**](src/Controller/LotController.php#L158): Parameter #1 $createdBy of method App\Entity\Emprunt::setCreatedBy()   

- [ ] [**Ligne 164**](src/Controller/LotController.php#L164): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 166**](src/Controller/LotController.php#L166): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 221**](src/Controller/LotController.php#L221): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 223**](src/Controller/LotController.php#L223): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 257**](src/Controller/LotController.php#L257): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 295**](src/Controller/LotController.php#L295): Parameter #1 $users of method                                          

- [ ] [**Ligne 312**](src/Controller/LotController.php#L312): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 318**](src/Controller/LotController.php#L318): Cannot call method addLot() on App\Entity\Campagne|null.               

- [ ] [**Ligne 324**](src/Controller/LotController.php#L324): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 336**](src/Controller/LotController.php#L336): Call to an undefined method Doctrine\ORM\EntityRepository<App\Entity\  

- [ ] [**Ligne 341**](src/Controller/LotController.php#L341): Call to an undefined method Doctrine\ORM\EntityRepository<App\Entity\  

- [ ] [**Ligne 343**](src/Controller/LotController.php#L343): Call to an undefined method Doctrine\ORM\EntityRepository<App\Entity\  

- [ ] [**Ligne 344**](src/Controller/LotController.php#L344): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 346**](src/Controller/LotController.php#L346): Parameter #2 $array of function array_map expects array, mixed given.  

- [ ] [**Ligne 366**](src/Controller/LotController.php#L366): Cannot call method getDateDebut() on App\Entity\Campagne|null.         

- [ ] [**Ligne 367**](src/Controller/LotController.php#L367): Cannot call method getDateFin() on App\Entity\Campagne|null.           

- [ ] [**Ligne 388**](src/Controller/LotController.php#L388): Parameter #1 $dateRetourPrevue of method                               

- [ ] [**Ligne 401**](src/Controller/LotController.php#L401): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 431**](src/Controller/LotController.php#L431): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 434**](src/Controller/LotController.php#L434): Cannot call method getSite() on App\Entity\Campagne|null.              


#### [Controller/MaintenanceController.php](src/Controller/MaintenanceController.php)

- [ ] [**Ligne 76**](src/Controller/MaintenanceController.php#L76): Parameter #3 $adminId of method App\Services\PurgeService::executer()  


#### [Controller/ObservationController.php](src/Controller/ObservationController.php)

- [ ] [**Ligne 91**](src/Controller/ObservationController.php#L91): Cannot call method getSite() on App\Entity\Boite|null.    

- [ ] [**Ligne 96**](src/Controller/ObservationController.php#L96): Cannot call method getNumero() on App\Entity\Boite|null.  

- [ ] [**Ligne 114**](src/Controller/ObservationController.php#L114): Cannot call method getSite() on App\Entity\Boite|null.    

- [ ] [**Ligne 118**](src/Controller/ObservationController.php#L118): Cannot call method getNumero() on App\Entity\Boite|null.  


#### [Controller/PanierController.php](src/Controller/PanierController.php)

- [ ] [**Ligne 76**](src/Controller/PanierController.php#L76): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 79**](src/Controller/PanierController.php#L79): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 84**](src/Controller/PanierController.php#L84): Cannot call method getSoudures() on App\Entity\Campagne|null.          

- [ ] [**Ligne 85**](src/Controller/PanierController.php#L85): Cannot call method getId() on App\Entity\Radiogramme|null.             

- [ ] [**Ligne 92**](src/Controller/PanierController.php#L92): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 106**](src/Controller/PanierController.php#L106): Cannot call method addSoudure() on App\Entity\Campagne|null.           

- [ ] [**Ligne 110**](src/Controller/PanierController.php#L110): Cannot call method getNextPosition() on App\Entity\Campagne|null.      

- [ ] [**Ligne 118**](src/Controller/PanierController.php#L118): Cannot call method getNom() on App\Entity\Campagne|null.               

- [ ] [**Ligne 141**](src/Controller/PanierController.php#L141): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 182**](src/Controller/PanierController.php#L182): PHPDoc tag @return with type array<App\Entity\Lot> is incompatible wi  

- [ ] [**Ligne 191**](src/Controller/PanierController.php#L191): Method App\Controller\PanierController::lotsDansPerimetre() return     


#### [Controller/RadiogrammeController.php](src/Controller/RadiogrammeController.php)

- [ ] [**Ligne 42**](src/Controller/RadiogrammeController.php#L42): Parameter #1 $site of method App\Services\SiteScope::verifier()  


#### [Controller/RelanceController.php](src/Controller/RelanceController.php)

- [ ] [**Ligne 47**](src/Controller/RelanceController.php#L47): Cannot call method getSite() on App\Entity\Campagne|null.      

- [ ] [**Ligne 70**](src/Controller/RelanceController.php#L70): Cannot call method getSite() on App\Entity\Campagne|null.      

- [ ] [**Ligne 76**](src/Controller/RelanceController.php#L76): Cannot call method getId() on App\Entity\Campagne|null.        

- [ ] [**Ligne 91**](src/Controller/RelanceController.php#L91): Parameter #2 $objet of method                                  


#### [Entity/Boite.php](src/Entity/Boite.php)

- [ ] [**Ligne 28**](src/Entity/Boite.php#L28): Property App\Entity\Boite::$id (int|null) is never assigned int so it  


#### [Entity/Campagne.php](src/Entity/Campagne.php)

- [ ] [**Ligne 36**](src/Entity/Campagne.php#L36): Property App\Entity\Campagne::$id (int|null) is never assigned int so  


#### [Entity/CampagneSoudure.php](src/Entity/CampagneSoudure.php)

- [ ] [**Ligne 26**](src/Entity/CampagneSoudure.php#L26): Property App\Entity\CampagneSoudure::$id (int|null) is never assigned  


#### [Entity/Emprunt.php](src/Entity/Emprunt.php)

- [ ] [**Ligne 18**](src/Entity/Emprunt.php#L18): Property App\Entity\Emprunt::$id (int|null) is never assigned int so  


#### [Entity/Lot.php](src/Entity/Lot.php)

- [ ] [**Ligne 23**](src/Entity/Lot.php#L23): Property App\Entity\Lot::$id (int|null) is never assigned int so it  

- [ ] [**Ligne 187**](src/Entity/Lot.php#L187): Cannot call method getBoite() on App\Entity\Radiogramme|null.        


#### [Entity/Mouvement.php](src/Entity/Mouvement.php)

- [ ] [**Ligne 41**](src/Entity/Mouvement.php#L41): Property App\Entity\Mouvement::$id (int|null) is never assigned int    

- [ ] [**Ligne 60**](src/Entity/Mouvement.php#L60): Property App\Entity\Mouvement::$details type has no value type         

- [ ] [**Ligne 140**](src/Entity/Mouvement.php#L140): Method App\Entity\Mouvement::getDetails() return type has no value     

- [ ] [**Ligne 145**](src/Entity/Mouvement.php#L145): Method App\Entity\Mouvement::setDetails() has parameter $details with  


#### [Entity/Observation.php](src/Entity/Observation.php)

- [ ] [**Ligne 30**](src/Entity/Observation.php#L30): Property App\Entity\Observation::$id (int|null) is never assigned int  


#### [Entity/Radiogramme.php](src/Entity/Radiogramme.php)

- [ ] [**Ligne 17**](src/Entity/Radiogramme.php#L17): Property App\Entity\Radiogramme::$id (int|null) is never assigned int  


#### [Entity/RadiogrammeError.php](src/Entity/RadiogrammeError.php)

- [ ] [**Ligne 17**](src/Entity/RadiogrammeError.php#L17): Property App\Entity\RadiogrammeError::$id (int|null) is never          

- [ ] [**Ligne 68**](src/Entity/RadiogrammeError.php#L68): Property App\Entity\RadiogrammeError::$isIps (bool|null) is never      

- [ ] [**Ligne 71**](src/Entity/RadiogrammeError.php#L71): Property App\Entity\RadiogrammeError::$isQs (bool|null) is never       

- [ ] [**Ligne 83**](src/Entity/RadiogrammeError.php#L83): Property App\Entity\RadiogrammeError::$titulaire (string|null) is      

- [ ] [**Ligne 117**](src/Entity/RadiogrammeError.php#L117): Property App\Entity\RadiogrammeError::$donnees type has no value type  

- [ ] [**Ligne 516**](src/Entity/RadiogrammeError.php#L516): Method App\Entity\RadiogrammeError::getDonnees() should return array<  


#### [Entity/Relance.php](src/Entity/Relance.php)

- [ ] [**Ligne 21**](src/Entity/Relance.php#L21): Property App\Entity\Relance::$id (int|null) is never assigned int so  


#### [Entity/User.php](src/Entity/User.php)

- [ ] [**Ligne 21**](src/Entity/User.php#L21): Property App\Entity\User::$id (int|null) is never assigned int so it  

- [ ] [**Ligne 96**](src/Entity/User.php#L96): Method App\Entity\User::getUserIdentifier() should return             


#### [Repository/BoiteRepository.php](src/Repository/BoiteRepository.php)

- [ ] [**Ligne 29**](src/Repository/BoiteRepository.php#L29): Method App\Repository\BoiteRepository::search() has parameter          

- [ ] [**Ligne 42**](src/Repository/BoiteRepository.php#L42): Parameter #1 $string of function addcslashes expects string, mixed     

- [ ] [**Ligne 55**](src/Repository/BoiteRepository.php#L55): Method App\Repository\BoiteRepository::search() should return          

- [ ] [**Ligne 81**](src/Repository/BoiteRepository.php#L81): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 119**](src/Repository/BoiteRepository.php#L119): Cannot call method getBoite() on App\Entity\Radiogramme|null.          

- [ ] [**Ligne 163**](src/Repository/BoiteRepository.php#L163): Cannot call method getSite() on App\Entity\Campagne|null.              

- [ ] [**Ligne 167**](src/Repository/BoiteRepository.php#L167): Cannot call method getId() on App\Entity\Boite|null.                   

- [ ] [**Ligne 170**](src/Repository/BoiteRepository.php#L170): Method App\Repository\BoiteRepository::findForLot() should return      


#### [Repository/CampagneRepository.php](src/Repository/CampagneRepository.php)

- [ ] [**Ligne 36**](src/Repository/CampagneRepository.php#L36): Method App\Repository\CampagneRepository::findRecent() should return  


#### [Repository/EmpruntRepository.php](src/Repository/EmpruntRepository.php)

- [ ] [**Ligne 39**](src/Repository/EmpruntRepository.php#L39): Method App\Repository\EmpruntRepository::findEnRetard() should return  

- [ ] [**Ligne 55**](src/Repository/EmpruntRepository.php#L55): Method App\Repository\EmpruntRepository::findEnCours() should return   


#### [Repository/LotRepository.php](src/Repository/LotRepository.php)

- [ ] [**Ligne 30**](src/Repository/LotRepository.php#L30): Method App\Repository\LotRepository::findForSite() should return       

- [ ] [**Ligne 48**](src/Repository/LotRepository.php#L48): Method App\Repository\LotRepository::findForResponsable() should       

- [ ] [**Ligne 68**](src/Repository/LotRepository.php#L68): Method App\Repository\LotRepository::findNonResolusPourEmail() should  

- [ ] [**Ligne 91**](src/Repository/LotRepository.php#L91): Method App\Repository\LotRepository::entreprises() should return list  

- [ ] [**Ligne 91**](src/Repository/LotRepository.php#L91): Parameter #2 $callback of function array_filter expects                

- [ ] [**Ligne 121**](src/Repository/LotRepository.php#L121): Cannot access offset 'entreprise' on mixed.                            

- [ ] [**Ligne 121**](src/Repository/LotRepository.php#L121): Cannot cast mixed to string.                                           

- [ ] [**Ligne 122**](src/Repository/LotRepository.php#L122): Cannot access offset 'email' on mixed.                                 

- [ ] [**Ligne 122**](src/Repository/LotRepository.php#L122): Parameter #1 $string of function mb_strtolower expects string, mixed   

- [ ] [**Ligne 124**](src/Repository/LotRepository.php#L124): Cannot access offset 'compte' on mixed.                                

- [ ] [**Ligne 126**](src/Repository/LotRepository.php#L126): Cannot access offset 'nom' on mixed.                                   

- [ ] [**Ligne 127**](src/Repository/LotRepository.php#L127): Cannot access offset 'email' on mixed.                                 

- [ ] [**Ligne 128**](src/Repository/LotRepository.php#L128): Cannot access offset 'compte' on mixed.                                

- [ ] [**Ligne 133**](src/Repository/LotRepository.php#L133): Method App\Repository\LotRepository::responsablesParEntreprise()       

- [ ] [**Ligne 135**](src/Repository/LotRepository.php#L135): Parameter #1 $array (non-empty-list<array{nom: mixed, email: mixed, c  

- [ ] [**Ligne 146**](src/Repository/LotRepository.php#L146): Method App\Repository\LotRepository::findForBoite() should return      


#### [Repository/MouvementRepository.php](src/Repository/MouvementRepository.php)

- [ ] [**Ligne 26**](src/Repository/MouvementRepository.php#L26): Method App\Repository\MouvementRepository::findRecent() should return  


#### [Repository/ObservationRepository.php](src/Repository/ObservationRepository.php)

- [ ] [**Ligne 43**](src/Repository/ObservationRepository.php#L43): Method App\Repository\ObservationRepository::findForSites() should    

- [ ] [**Ligne 85**](src/Repository/ObservationRepository.php#L85): Argument of an invalid type mixed supplied for foreach, only          

- [ ] [**Ligne 86**](src/Repository/ObservationRepository.php#L86): Cannot access offset 'n' on mixed.                                    

- [ ] [**Ligne 86**](src/Repository/ObservationRepository.php#L86): Cannot access offset 'statut' on mixed.                               

- [ ] [**Ligne 86**](src/Repository/ObservationRepository.php#L86): Cannot cast mixed to int.                                             

- [ ] [**Ligne 86**](src/Repository/ObservationRepository.php#L86): Possibly invalid array key type mixed.                                

- [ ] [**Ligne 89**](src/Repository/ObservationRepository.php#L89): Method App\Repository\ObservationRepository::countParStatut() should  


#### [Repository/RadiogrammeErrorRepository.php](src/Repository/RadiogrammeErrorRepository.php)

- [ ] [**Ligne 19**](src/Repository/RadiogrammeErrorRepository.php#L19): Class App\Repository\RadiogrammeErrorRepository has PHPDoc tag         

- [ ] [**Ligne 19**](src/Repository/RadiogrammeErrorRepository.php#L19): Class App\Repository\RadiogrammeErrorRepository has PHPDoc tag         

- [ ] [**Ligne 19**](src/Repository/RadiogrammeErrorRepository.php#L19): Class App\Repository\RadiogrammeErrorRepository has PHPDoc tag         

- [ ] [**Ligne 19**](src/Repository/RadiogrammeErrorRepository.php#L19): Class App\Repository\RadiogrammeErrorRepository has PHPDoc tag         

- [ ] [**Ligne 35**](src/Repository/RadiogrammeErrorRepository.php#L35): Method App\Repository\RadiogrammeErrorRepository::findUnresolved()     

- [ ] [**Ligne 74**](src/Repository/RadiogrammeErrorRepository.php#L74): Method App\Repository\RadiogrammeErrorRepository::searchUnresolved()   

- [ ] [**Ligne 93**](src/Repository/RadiogrammeErrorRepository.php#L93): Method                                                                 

- [ ] [**Ligne 132**](src/Repository/RadiogrammeErrorRepository.php#L132): Method                                                                 

- [ ] [**Ligne 143**](src/Repository/RadiogrammeErrorRepository.php#L143): Cannot access offset 'motif' on mixed.                                 

- [ ] [**Ligne 143**](src/Repository/RadiogrammeErrorRepository.php#L143): Cannot access offset 'n' on mixed.                                     

- [ ] [**Ligne 143**](src/Repository/RadiogrammeErrorRepository.php#L143): Cannot cast mixed to int.                                              

- [ ] [**Ligne 143**](src/Repository/RadiogrammeErrorRepository.php#L143): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 154**](src/Repository/RadiogrammeErrorRepository.php#L154): Method                                                                 

- [ ] [**Ligne 170**](src/Repository/RadiogrammeErrorRepository.php#L170): Method App\Repository\RadiogrammeErrorRepository::findByErrorType()    


#### [Repository/RadiogrammeRepository.php](src/Repository/RadiogrammeRepository.php)

- [ ] [**Ligne 53**](src/Repository/RadiogrammeRepository.php#L53): Method App\Repository\RadiogrammeRepository::search() should return    

- [ ] [**Ligne 66**](src/Repository/RadiogrammeRepository.php#L66): Method App\Repository\RadiogrammeRepository::countByCriteria() has     

- [ ] [**Ligne 68**](src/Repository/RadiogrammeRepository.php#L68): Parameter #2 $sites of method                                          

- [ ] [**Ligne 91**](src/Repository/RadiogrammeRepository.php#L91): Cannot cast mixed to string.                                           

- [ ] [**Ligne 91**](src/Repository/RadiogrammeRepository.php#L91): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 103**](src/Repository/RadiogrammeRepository.php#L103): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 110**](src/Repository/RadiogrammeRepository.php#L110): Method App\Repository\RadiogrammeRepository::getFilterOptions()        


#### [Repository/RelanceRepository.php](src/Repository/RelanceRepository.php)

- [ ] [**Ligne 28**](src/Repository/RelanceRepository.php#L28): Method App\Repository\RelanceRepository::findForDestinataire() should  


#### [Repository/UserRepository.php](src/Repository/UserRepository.php)

- [ ] [**Ligne 29**](src/Repository/UserRepository.php#L29): Method App\Repository\UserRepository::findAdminsDuSite() should  

- [ ] [**Ligne 42**](src/Repository/UserRepository.php#L42): Method App\Repository\UserRepository::findResponsables() should  


#### [Services/AuditLogger.php](src/Services/AuditLogger.php)

- [ ] [**Ligne 31**](src/Services/AuditLogger.php#L31): Parameter #1 $user of method App\Entity\Mouvement::setUser() expects  

- [ ] [**Ligne 37**](src/Services/AuditLogger.php#L37): Parameter #1 $objetId of method App\Entity\Mouvement::setObjetId()    


#### [Services/BasketService.php](src/Services/BasketService.php)

- [ ] [**Ligne 44**](src/Services/BasketService.php#L44): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 71**](src/Services/BasketService.php#L71): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 103**](src/Services/BasketService.php#L103): Argument of an invalid type mixed supplied for foreach, only           

- [ ] [**Ligne 104**](src/Services/BasketService.php#L104): Cannot call method getId() on mixed.                                   

- [ ] [**Ligne 104**](src/Services/BasketService.php#L104): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 109**](src/Services/BasketService.php#L109): Anonymous function should return App\Entity\Radiogramme|null but       


#### [Services/BoiteSynchronizer.php](src/Services/BoiteSynchronizer.php)

- [ ] [**Ligne 46**](src/Services/BoiteSynchronizer.php#L46): Binary operation "." between mixed and '|' results in an error.        

- [ ] [**Ligne 46**](src/Services/BoiteSynchronizer.php#L46): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 48**](src/Services/BoiteSynchronizer.php#L48): Parameter #1 $numero of method App\Entity\Boite::setNumero() expects   

- [ ] [**Ligne 48**](src/Services/BoiteSynchronizer.php#L48): Parameter #1 $site of method App\Entity\Boite::setSite() expects       

- [ ] [**Ligne 54**](src/Services/BoiteSynchronizer.php#L54): Parameter #1 $armoire of method App\Entity\Boite::setArmoire()         

- [ ] [**Ligne 54**](src/Services/BoiteSynchronizer.php#L54): Parameter #1 $etagere of method App\Entity\Boite::setEtagere()         

- [ ] [**Ligne 54**](src/Services/BoiteSynchronizer.php#L54): Parameter #1 $traversee of method App\Entity\Boite::setTraversee()     


#### [Services/Import/RadiogrammeImporter.php](src/Services/Import/RadiogrammeImporter.php)

- [ ] [**Ligne 82**](src/Services/Import/RadiogrammeImporter.php#L82): Parameter #1 $array of function array_flip expects array<int|string>,  

- [ ] [**Ligne 83**](src/Services/Import/RadiogrammeImporter.php#L83): Parameter #1 $callback of function array_map expects                   

- [ ] [**Ligne 114**](src/Services/Import/RadiogrammeImporter.php#L114): Variable $contenu might not be defined.                                

- [ ] [**Ligne 117**](src/Services/Import/RadiogrammeImporter.php#L117): Variable $map might not be defined.                                    

- [ ] [**Ligne 130**](src/Services/Import/RadiogrammeImporter.php#L130): Parameter #1 $stream of function fwrite expects resource,              

- [ ] [**Ligne 134**](src/Services/Import/RadiogrammeImporter.php#L134): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 138**](src/Services/Import/RadiogrammeImporter.php#L138): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 140**](src/Services/Import/RadiogrammeImporter.php#L140): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 141**](src/Services/Import/RadiogrammeImporter.php#L141): Cannot cast mixed to string.                                           

- [ ] [**Ligne 145**](src/Services/Import/RadiogrammeImporter.php#L145): Parameter #1 $stream of function fwrite expects resource,              

- [ ] [**Ligne 152**](src/Services/Import/RadiogrammeImporter.php#L152): Parameter #1 $stream of function fclose expects resource,              

- [ ] [**Ligne 153**](src/Services/Import/RadiogrammeImporter.php#L153): Parameter #1 $stream of function fclose expects resource,              

- [ ] [**Ligne 174**](src/Services/Import/RadiogrammeImporter.php#L174): Method App\Services\Import\RadiogrammeImporter::rapport() should       

- [ ] [**Ligne 218**](src/Services/Import/RadiogrammeImporter.php#L218): Parameter #1 $cells of class OpenSpout\Common\Entity\Row constructor   

- [ ] [**Ligne 219**](src/Services/Import/RadiogrammeImporter.php#L219): Parameter #1 $value of static method                                   

- [ ] [**Ligne 249**](src/Services/Import/RadiogrammeImporter.php#L249): Cannot cast mixed to int.                                              

- [ ] [**Ligne 260**](src/Services/Import/RadiogrammeImporter.php#L260): Cannot cast mixed to int.                                              

- [ ] [**Ligne 260**](src/Services/Import/RadiogrammeImporter.php#L260): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 274**](src/Services/Import/RadiogrammeImporter.php#L274): Cannot access offset 'tranche' on mixed.                               

- [ ] [**Ligne 274**](src/Services/Import/RadiogrammeImporter.php#L274): Cannot cast mixed to string.                                           

- [ ] [**Ligne 278**](src/Services/Import/RadiogrammeImporter.php#L278): Cannot access offset 'systeme' on mixed.                               

- [ ] [**Ligne 278**](src/Services/Import/RadiogrammeImporter.php#L278): Cannot cast mixed to string.                                           

- [ ] [**Ligne 279**](src/Services/Import/RadiogrammeImporter.php#L279): Cannot access offset 'repere' on mixed.                                

- [ ] [**Ligne 279**](src/Services/Import/RadiogrammeImporter.php#L279): Cannot cast mixed to string.                                           

- [ ] [**Ligne 280**](src/Services/Import/RadiogrammeImporter.php#L280): Cannot access offset 'traversee' on mixed.                             

- [ ] [**Ligne 280**](src/Services/Import/RadiogrammeImporter.php#L280): Cannot cast mixed to string.                                           

- [ ] [**Ligne 281**](src/Services/Import/RadiogrammeImporter.php#L281): Cannot access offset 'boite' on mixed.                                 

- [ ] [**Ligne 281**](src/Services/Import/RadiogrammeImporter.php#L281): Cannot cast mixed to string.                                           

- [ ] [**Ligne 282**](src/Services/Import/RadiogrammeImporter.php#L282): Cannot access offset 'titulaire' on mixed.                             

- [ ] [**Ligne 282**](src/Services/Import/RadiogrammeImporter.php#L282): Cannot cast mixed to string.                                           

- [ ] [**Ligne 283**](src/Services/Import/RadiogrammeImporter.php#L283): Cannot access offset 'isIps' on mixed.                                 

- [ ] [**Ligne 284**](src/Services/Import/RadiogrammeImporter.php#L284): Cannot access offset 'isQs' on mixed.                                  

- [ ] [**Ligne 285**](src/Services/Import/RadiogrammeImporter.php#L285): Parameter #1 $string of function mb_substr expects string, mixed       

- [ ] [**Ligne 286**](src/Services/Import/RadiogrammeImporter.php#L286): Binary operation "." between mixed and ' (ligne ' results in an        

- [ ] [**Ligne 286**](src/Services/Import/RadiogrammeImporter.php#L286): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 286**](src/Services/Import/RadiogrammeImporter.php#L286): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 287**](src/Services/Import/RadiogrammeImporter.php#L287): Parameter #1 $string of function mb_substr expects string, mixed       

- [ ] [**Ligne 288**](src/Services/Import/RadiogrammeImporter.php#L288): Cannot cast mixed to int.                                              

- [ ] [**Ligne 313**](src/Services/Import/RadiogrammeImporter.php#L313): Cannot cast mixed to int.                                              

- [ ] [**Ligne 376**](src/Services/Import/RadiogrammeImporter.php#L376): Parameter #1 $cells of class OpenSpout\Common\Entity\Row constructor   

- [ ] [**Ligne 377**](src/Services/Import/RadiogrammeImporter.php#L377): Parameter #1 $value of static method                                   

- [ ] [**Ligne 387**](src/Services/Import/RadiogrammeImporter.php#L387): Cannot cast mixed to int.                                              

- [ ] [**Ligne 388**](src/Services/Import/RadiogrammeImporter.php#L388): Cannot cast mixed to int.                                              

- [ ] [**Ligne 423**](src/Services/Import/RadiogrammeImporter.php#L423): Parameter #1 $stream of function fgets expects resource,               

- [ ] [**Ligne 424**](src/Services/Import/RadiogrammeImporter.php#L424): Generator expects value type array<string, mixed>, mixed given.        

- [ ] [**Ligne 426**](src/Services/Import/RadiogrammeImporter.php#L426): Parameter #1 $stream of function fclose expects resource,              


#### [Services/Import/RadiogrammeNormalizer.php](src/Services/Import/RadiogrammeNormalizer.php)

- [ ] [**Ligne 101**](src/Services/Import/RadiogrammeNormalizer.php#L101): Cannot cast mixed to string.                                           

- [ ] [**Ligne 134**](src/Services/Import/RadiogrammeNormalizer.php#L134): Offset 'bigramme' might not exist on array{site: string, tranche:      

- [ ] [**Ligne 134**](src/Services/Import/RadiogrammeNormalizer.php#L134): Offset 'ligne' might not exist on array{site: string, tranche: int,    

- [ ] [**Ligne 135**](src/Services/Import/RadiogrammeNormalizer.php#L135): Offset 'iso' might not exist on array{site: string, tranche: int,      

- [ ] [**Ligne 135**](src/Services/Import/RadiogrammeNormalizer.php#L135): Offset 'visite' might not exist on array{site: string, tranche: int,   

- [ ] [**Ligne 156**](src/Services/Import/RadiogrammeNormalizer.php#L156): Parameter #3 $subject of function preg_replace expects array<float|in  

- [ ] [**Ligne 224**](src/Services/Import/RadiogrammeNormalizer.php#L224): Parameter #3 $subject of function preg_replace expects array<float|in  


#### [Services/Import/SpreadsheetReader.php](src/Services/Import/SpreadsheetReader.php)

- [ ] [**Ligne 29**](src/Services/Import/SpreadsheetReader.php#L29): Parameter #1 $headers of method                                        

- [ ] [**Ligne 67**](src/Services/Import/SpreadsheetReader.php#L67): Generator expects value type array<int, mixed>, array<mixed> given.    


#### [Services/ImportDataService.php](src/Services/ImportDataService.php)

- [ ] [**Ligne 19**](src/Services/ImportDataService.php#L19): Property App\Services\ImportDataService::$errorRecords type has no     

- [ ] [**Ligne 20**](src/Services/ImportDataService.php#L20): Property App\Services\ImportDataService::$errorTypes type has no       

- [ ] [**Ligne 28**](src/Services/ImportDataService.php#L28): Property App\Services\ImportDataService::$entityManager                

- [ ] [**Ligne 31**](src/Services/ImportDataService.php#L31): Method App\Services\ImportDataService::importData() has parameter      

- [ ] [**Ligne 86**](src/Services/ImportDataService.php#L86): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 104**](src/Services/ImportDataService.php#L104): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 113**](src/Services/ImportDataService.php#L113): Parameter #1 $record of method                                         

- [ ] [**Ligne 171**](src/Services/ImportDataService.php#L171): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 174**](src/Services/ImportDataService.php#L174): Parameter #2 ...$values of function sprintf expects                    

- [ ] [**Ligne 247**](src/Services/ImportDataService.php#L247): Method App\Services\ImportDataService::processBatch() is unused.       

- [ ] [**Ligne 247**](src/Services/ImportDataService.php#L247): Method App\Services\ImportDataService::processBatch() return type has  

- [ ] [**Ligne 266**](src/Services/ImportDataService.php#L266): Negated boolean expression is always false.                            

- [ ] [**Ligne 287**](src/Services/ImportDataService.php#L287): Property App\Services\ImportDataService::$entityManager                

- [ ] [**Ligne 290**](src/Services/ImportDataService.php#L290): Property App\Services\ImportDataService::$entityManager                

- [ ] [**Ligne 297**](src/Services/ImportDataService.php#L297): Method                                                                 

- [ ] [**Ligne 303**](src/Services/ImportDataService.php#L303): Parameter #1 $dateString of method                                     

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between mixed and '-' results in an error.        

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 310**](src/Services/ImportDataService.php#L310): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 345**](src/Services/ImportDataService.php#L345): Method App\Services\ImportDataService::handleImportError() has         

- [ ] [**Ligne 365**](src/Services/ImportDataService.php#L365): Cannot use ++ on mixed.                                                

- [ ] [**Ligne 375**](src/Services/ImportDataService.php#L375): Parameter #3 ...$values of function sprintf expects                    

- [ ] [**Ligne 381**](src/Services/ImportDataService.php#L381): Method App\Services\ImportDataService::countTotalRecords() has         

- [ ] [**Ligne 386**](src/Services/ImportDataService.php#L386): Binary operation "." between non-falsy-string and mixed results in an  

- [ ] [**Ligne 408**](src/Services/ImportDataService.php#L408): Method App\Services\ImportDataService::createOrUpdateRadiogramme()     

- [ ] [**Ligne 432**](src/Services/ImportDataService.php#L432): Parameter #1 $dateString of method                                     

- [ ] [**Ligne 437**](src/Services/ImportDataService.php#L437): Part $dateString (mixed) of encapsed string cannot be cast to string.  

- [ ] [**Ligne 444**](src/Services/ImportDataService.php#L444): Binary operation "." between 'Tranche invalide ou…' and mixed results  

- [ ] [**Ligne 446**](src/Services/ImportDataService.php#L446): Parameter #1 $site of method App\Entity\Radiogramme::setSite()         

- [ ] [**Ligne 448**](src/Services/ImportDataService.php#L448): Parameter #1 $systeme of method App\Entity\Radiogramme::setSysteme()   

- [ ] [**Ligne 449**](src/Services/ImportDataService.php#L449): Parameter #1 $ligne of method App\Entity\Radiogramme::setLigne()       

- [ ] [**Ligne 450**](src/Services/ImportDataService.php#L450): Parameter #1 $bigramme of method                                       

- [ ] [**Ligne 451**](src/Services/ImportDataService.php#L451): Parameter #1 $pp of method App\Entity\Radiogramme::setPp() expects     

- [ ] [**Ligne 452**](src/Services/ImportDataService.php#L452): Parameter #1 $iso of method App\Entity\Radiogramme::setIso() expects   

- [ ] [**Ligne 453**](src/Services/ImportDataService.php#L453): Parameter #1 $repere of method App\Entity\Radiogramme::setRepere()     

- [ ] [**Ligne 454**](src/Services/ImportDataService.php#L454): Parameter #1 $visite of method App\Entity\Radiogramme::setVisite()     

- [ ] [**Ligne 455**](src/Services/ImportDataService.php#L455): Parameter #1 $traversee of method                                      

- [ ] [**Ligne 456**](src/Services/ImportDataService.php#L456): Parameter #1 $armoire of method App\Entity\Radiogramme::setArmoire()   

- [ ] [**Ligne 457**](src/Services/ImportDataService.php#L457): Parameter #1 $etagere of method App\Entity\Radiogramme::setEtagere()   

- [ ] [**Ligne 458**](src/Services/ImportDataService.php#L458): Parameter #1 $boite of method App\Entity\Radiogramme::setBoite()       

- [ ] [**Ligne 459**](src/Services/ImportDataService.php#L459): Parameter #1 $oi of method App\Entity\Radiogramme::setOi() expects     

- [ ] [**Ligne 461**](src/Services/ImportDataService.php#L461): Parameter #1 $rf of method App\Entity\Radiogramme::setRf() expects     

- [ ] [**Ligne 464**](src/Services/ImportDataService.php#L464): Parameter #1 $cpp of method App\Entity\Radiogramme::setCpp() expects   

- [ ] [**Ligne 465**](src/Services/ImportDataService.php#L465): Parameter #1 $csp of method App\Entity\Radiogramme::setCsp() expects   

- [ ] [**Ligne 466**](src/Services/ImportDataService.php#L466): Parameter #1 $commande of method                                       

- [ ] [**Ligne 469**](src/Services/ImportDataService.php#L469): Strict comparison using !== between mixed and null will always         

- [ ] [**Ligne 470**](src/Services/ImportDataService.php#L470): Parameter #1 $titulaire of method                                      

- [ ] [**Ligne 476**](src/Services/ImportDataService.php#L476): Parameter #1 $observation of method                                    

- [ ] [**Ligne 530**](src/Services/ImportDataService.php#L530): Cannot access offset 'record' on mixed.                                

- [ ] [**Ligne 531**](src/Services/ImportDataService.php#L531): Cannot access offset 'errorType' on mixed.                             

- [ ] [**Ligne 532**](src/Services/ImportDataService.php#L532): Cannot access offset 'errorMessage' on mixed.                          

- [ ] [**Ligne 535**](src/Services/ImportDataService.php#L535): Parameter #1 $record of method                                         

- [ ] [**Ligne 546**](src/Services/ImportDataService.php#L546): Parameter #1 $entityManager of method                                  

- [ ] [**Ligne 557**](src/Services/ImportDataService.php#L557): Cannot access offset 'site' on mixed.                                  

- [ ] [**Ligne 557**](src/Services/ImportDataService.php#L557): Parameter #1 $site of method App\Entity\RadiogrammeError::setSite()    

- [ ] [**Ligne 560**](src/Services/ImportDataService.php#L560): Cannot access offset 'tranche' on mixed.                               

- [ ] [**Ligne 560**](src/Services/ImportDataService.php#L560): Strict comparison using !== between mixed and null will always         

- [ ] [**Ligne 561**](src/Services/ImportDataService.php#L561): Cannot cast mixed to int.                                              

- [ ] [**Ligne 569**](src/Services/ImportDataService.php#L569): Cannot access offset 'systeme' on mixed.                               

- [ ] [**Ligne 569**](src/Services/ImportDataService.php#L569): Strict comparison using !== between mixed and null will always         

- [ ] [**Ligne 571**](src/Services/ImportDataService.php#L571): Parameter #1 $string of function substr expects string, mixed given.   

- [ ] [**Ligne 577**](src/Services/ImportDataService.php#L577): Cannot access offset 'ligne' on mixed.                                 

- [ ] [**Ligne 577**](src/Services/ImportDataService.php#L577): Parameter #1 $ligne of method App\Entity\RadiogrammeError::setLigne()  

- [ ] [**Ligne 578**](src/Services/ImportDataService.php#L578): Cannot access offset 'bigramme' on mixed.                              

- [ ] [**Ligne 578**](src/Services/ImportDataService.php#L578): Parameter #1 $bigramme of method                                       

- [ ] [**Ligne 579**](src/Services/ImportDataService.php#L579): Cannot access offset 'pp' on mixed.                                    

- [ ] [**Ligne 579**](src/Services/ImportDataService.php#L579): Parameter #1 $pp of method App\Entity\RadiogrammeError::setPp()        

- [ ] [**Ligne 580**](src/Services/ImportDataService.php#L580): Cannot access offset 'iso' on mixed.                                   

- [ ] [**Ligne 580**](src/Services/ImportDataService.php#L580): Parameter #1 $iso of method App\Entity\RadiogrammeError::setIso()      

- [ ] [**Ligne 583**](src/Services/ImportDataService.php#L583): Cannot access offset 'repere' on mixed.                                

- [ ] [**Ligne 583**](src/Services/ImportDataService.php#L583): Strict comparison using !== between mixed and null will always         

- [ ] [**Ligne 584**](src/Services/ImportDataService.php#L584): Parameter #1 $repere of method                                         

- [ ] [**Ligne 590**](src/Services/ImportDataService.php#L590): Cannot access offset 'visite' on mixed.                                

- [ ] [**Ligne 590**](src/Services/ImportDataService.php#L590): Parameter #1 $visite of method                                         

- [ ] [**Ligne 593**](src/Services/ImportDataService.php#L593): Cannot access offset 'traversee' on mixed.                             

- [ ] [**Ligne 593**](src/Services/ImportDataService.php#L593): Strict comparison using !== between mixed and null will always         

- [ ] [**Ligne 594**](src/Services/ImportDataService.php#L594): Parameter #1 $traversee of method                                      

- [ ] [**Ligne 600**](src/Services/ImportDataService.php#L600): Cannot access offset 'armoire' on mixed.                               

- [ ] [**Ligne 600**](src/Services/ImportDataService.php#L600): Parameter #1 $armoire of method                                        

- [ ] [**Ligne 601**](src/Services/ImportDataService.php#L601): Cannot access offset 'etagere' on mixed.                               

- [ ] [**Ligne 601**](src/Services/ImportDataService.php#L601): Parameter #1 $etagere of method                                        

- [ ] [**Ligne 602**](src/Services/ImportDataService.php#L602): Cannot access offset 'boite' on mixed.                                 

- [ ] [**Ligne 602**](src/Services/ImportDataService.php#L602): Parameter #1 $boite of method App\Entity\RadiogrammeError::setBoite()  

- [ ] [**Ligne 603**](src/Services/ImportDataService.php#L603): Cannot access offset 'oi' on mixed.                                    

- [ ] [**Ligne 603**](src/Services/ImportDataService.php#L603): Parameter #1 $oi of method App\Entity\RadiogrammeError::setOi()        

- [ ] [**Ligne 606**](src/Services/ImportDataService.php#L606): Cannot access offset 'date' on mixed.                                  

- [ ] [**Ligne 610**](src/Services/ImportDataService.php#L610): Parameter #1 $datetime of class DateTime constructor expects string,   

- [ ] [**Ligne 617**](src/Services/ImportDataService.php#L617): Cannot access offset 'rf' on mixed.                                    

- [ ] [**Ligne 617**](src/Services/ImportDataService.php#L617): Parameter #1 $rf of method App\Entity\RadiogrammeError::setRf()        

- [ ] [**Ligne 618**](src/Services/ImportDataService.php#L618): Cannot access offset 'isIps' on mixed.                                 

- [ ] [**Ligne 619**](src/Services/ImportDataService.php#L619): Cannot access offset 'isQs' on mixed.                                  

- [ ] [**Ligne 620**](src/Services/ImportDataService.php#L620): Cannot access offset 'cpp' on mixed.                                   

- [ ] [**Ligne 620**](src/Services/ImportDataService.php#L620): Parameter #1 $cpp of method App\Entity\RadiogrammeError::setCpp()      

- [ ] [**Ligne 621**](src/Services/ImportDataService.php#L621): Cannot access offset 'csp' on mixed.                                   

- [ ] [**Ligne 621**](src/Services/ImportDataService.php#L621): Parameter #1 $csp of method App\Entity\RadiogrammeError::setCsp()      

- [ ] [**Ligne 622**](src/Services/ImportDataService.php#L622): Cannot access offset 'commande' on mixed.                              

- [ ] [**Ligne 622**](src/Services/ImportDataService.php#L622): Parameter #1 $commande of method                                       

- [ ] [**Ligne 625**](src/Services/ImportDataService.php#L625): Cannot access offset 'titulaire' on mixed.                             

- [ ] [**Ligne 625**](src/Services/ImportDataService.php#L625): Strict comparison using !== between mixed and null will always         

- [ ] [**Ligne 626**](src/Services/ImportDataService.php#L626): Parameter #1 $titulaire of method                                      

- [ ] [**Ligne 632**](src/Services/ImportDataService.php#L632): Cannot access offset 'observation' on mixed.                           

- [ ] [**Ligne 632**](src/Services/ImportDataService.php#L632): Parameter #1 $observation of method                                    

- [ ] [**Ligne 635**](src/Services/ImportDataService.php#L635): Parameter #1 $errorType of method                                      

- [ ] [**Ligne 636**](src/Services/ImportDataService.php#L636): Parameter #1 $errorMessage of method                                   

- [ ] [**Ligne 645**](src/Services/ImportDataService.php#L645): Parameter #2 $entityManager of method                                  

- [ ] [**Ligne 666**](src/Services/ImportDataService.php#L666): Parameter #2 $entityManager of method                                  

- [ ] [**Ligne 682**](src/Services/ImportDataService.php#L682): Parameter #3 ...$values of function sprintf expects                    


#### [Services/PurgeService.php](src/Services/PurgeService.php)

- [ ] [**Ligne 43**](src/Services/PurgeService.php#L43): Parameter #1 $callback of function array_map expects                  

- [ ] [**Ligne 77**](src/Services/PurgeService.php#L77): Cannot cast mixed to int.                                             

- [ ] [**Ligne 285**](src/Services/PurgeService.php#L285): Method App\Services\PurgeService::etape() should return array{label:  


#### [Services/RelanceService.php](src/Services/RelanceService.php)

- [ ] [**Ligne 76**](src/Services/RelanceService.php#L76): Method App\Services\RelanceService::suivi() has parameter $sites with  

- [ ] [**Ligne 79**](src/Services/RelanceService.php#L79): Parameter #1 $sites of method App\Services\RelanceService::groupes()   

- [ ] [**Ligne 99**](src/Services/RelanceService.php#L99): Parameter #1 $emprunts of method                                       


#### [Services/SortieMailer.php](src/Services/SortieMailer.php)

- [ ] [**Ligne 53**](src/Services/SortieMailer.php#L53): Anonymous function never returns null so it can be removed from the  

- [ ] [**Ligne 54**](src/Services/SortieMailer.php#L54): Cannot call method getSite() on App\Entity\Campagne|null.            

- [ ] [**Ligne 68**](src/Services/SortieMailer.php#L68): Cannot call method getNom() on App\Entity\Campagne|null.             

- [ ] [**Ligne 68**](src/Services/SortieMailer.php#L68): Cannot call method getSite() on App\Entity\Campagne|null.            

- [ ] [**Ligne 98**](src/Services/SortieMailer.php#L98): Cannot call method getSite() on App\Entity\Campagne|null.            


#### [Services/StatsService.php](src/Services/StatsService.php)

- [ ] [**Ligne 47**](src/Services/StatsService.php#L47): Parameter #3 $types of method                                          

- [ ] [**Ligne 50**](src/Services/StatsService.php#L50): Cannot cast mixed to string.                                           

- [ ] [**Ligne 50**](src/Services/StatsService.php#L50): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 51**](src/Services/StatsService.php#L51): Cannot cast mixed to int.                                              

- [ ] [**Ligne 51**](src/Services/StatsService.php#L51): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 52**](src/Services/StatsService.php#L52): Cannot cast mixed to int.                                              

- [ ] [**Ligne 52**](src/Services/StatsService.php#L52): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 53**](src/Services/StatsService.php#L53): Cannot cast mixed to int.                                              

- [ ] [**Ligne 53**](src/Services/StatsService.php#L53): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 60**](src/Services/StatsService.php#L60): Parameter #3 $types of method                                          

- [ ] [**Ligne 63**](src/Services/StatsService.php#L63): Cannot cast mixed to string.                                           

- [ ] [**Ligne 63**](src/Services/StatsService.php#L63): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 64**](src/Services/StatsService.php#L64): Cannot cast mixed to int.                                              

- [ ] [**Ligne 64**](src/Services/StatsService.php#L64): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 66**](src/Services/StatsService.php#L66): Cannot cast mixed to int.                                              

- [ ] [**Ligne 66**](src/Services/StatsService.php#L66): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 82**](src/Services/StatsService.php#L82): Parameter #3 $types of method                                          

- [ ] [**Ligne 88**](src/Services/StatsService.php#L88): Cannot cast mixed to string.                                           

- [ ] [**Ligne 88**](src/Services/StatsService.php#L88): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 89**](src/Services/StatsService.php#L89): Cannot cast mixed to int.                                              

- [ ] [**Ligne 89**](src/Services/StatsService.php#L89): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 90**](src/Services/StatsService.php#L90): Cannot cast mixed to int.                                              

- [ ] [**Ligne 90**](src/Services/StatsService.php#L90): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 97**](src/Services/StatsService.php#L97): Parameter #3 $types of method                                          

- [ ] [**Ligne 100**](src/Services/StatsService.php#L100): Cannot cast mixed to string.                                           

- [ ] [**Ligne 100**](src/Services/StatsService.php#L100): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 102**](src/Services/StatsService.php#L102): Cannot cast mixed to int.                                              

- [ ] [**Ligne 102**](src/Services/StatsService.php#L102): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 111**](src/Services/StatsService.php#L111): Parameter #3 $types of method                                          

- [ ] [**Ligne 114**](src/Services/StatsService.php#L114): Cannot cast mixed to string.                                           

- [ ] [**Ligne 114**](src/Services/StatsService.php#L114): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 115**](src/Services/StatsService.php#L115): Cannot cast mixed to int.                                              

- [ ] [**Ligne 115**](src/Services/StatsService.php#L115): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 123**](src/Services/StatsService.php#L123): Parameter #3 $types of method                                          

- [ ] [**Ligne 126**](src/Services/StatsService.php#L126): Cannot cast mixed to string.                                           

- [ ] [**Ligne 126**](src/Services/StatsService.php#L126): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 128**](src/Services/StatsService.php#L128): Cannot cast mixed to int.                                              

- [ ] [**Ligne 128**](src/Services/StatsService.php#L128): Possibly invalid array key type mixed.                                 

- [ ] [**Ligne 148**](src/Services/StatsService.php#L148): Cannot cast mixed to int.                                              

- [ ] [**Ligne 148**](src/Services/StatsService.php#L148): Cannot cast mixed to int.                                              

- [ ] [**Ligne 152**](src/Services/StatsService.php#L152): Parameter #3 $types of method                                          

- [ ] [**Ligne 159**](src/Services/StatsService.php#L159): Cannot cast mixed to int.                                              

- [ ] [**Ligne 178**](src/Services/StatsService.php#L178): Method App\Services\StatsService::filtre() should return               

### Problèmes détectés par Psalm



### Problèmes détectés par PHPMD

- [ ] [**Command/CleanRadiogrammeErrorsCommand.php:58**](src/Command/CleanRadiogrammeErrorsCommand.php#L58): CyclomaticComplexity - The method execute() has a Cyclomatic Complexity of 11. The configured cyclomatic complexity threshold is 10.
- [ ] [**Command/CleanRadiogrammeErrorsCommand.php:58**](src/Command/CleanRadiogrammeErrorsCommand.php#L58): NPathComplexity - The method execute() has an NPath complexity of 768. The configured NPath complexity threshold is 200.
- [ ] [**Command/CleanRadiogrammeErrorsCommand.php:150**](src/Command/CleanRadiogrammeErrorsCommand.php#L150): UnusedFormalParameter - Avoid unused parameters such as '$limit'.
- [ ] [**Command/ExportRadiogrammeErrorsCommand.php:21**](src/Command/ExportRadiogrammeErrorsCommand.php#L21): LongVariable - Avoid excessively long variable names like $radiogrammeErrorRepository. Keep variable name length under 20.
- [ ] [**Command/ExportRadiogrammeErrorsCommand.php:50**](src/Command/ExportRadiogrammeErrorsCommand.php#L50): CyclomaticComplexity - The method execute() has a Cyclomatic Complexity of 11. The configured cyclomatic complexity threshold is 10.
- [ ] [**Command/ExportRadiogrammeErrorsCommand.php:50**](src/Command/ExportRadiogrammeErrorsCommand.php#L50): NPathComplexity - The method execute() has an NPath complexity of 528. The configured NPath complexity threshold is 200.
- [ ] [**Command/ExportRadiogrammeErrorsCommand.php:50**](src/Command/ExportRadiogrammeErrorsCommand.php#L50): ExcessiveMethodLength - The method execute() has 118 lines of code. Current threshold is set to 100. Avoid really long methods.
- [ ] [**Command/ExportRadiogrammeErrorsCommand.php:70**](src/Command/ExportRadiogrammeErrorsCommand.php#L70): ElseExpression - The method execute uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Command/ExportRadiogrammeErrorsCommand.php:81**](src/Command/ExportRadiogrammeErrorsCommand.php#L81): StaticAccess - Avoid using static access to class '\League\Csv\Writer' in method 'execute'.
- [ ] [**Command/ImportRadiogrammesCommand.php:46**](src/Command/ImportRadiogrammesCommand.php#L46): ErrorControlOperator - Remove error control operator '@' on line 101.
- [ ] [**Command/ImportRadiogrammesCommand.php:87**](src/Command/ImportRadiogrammesCommand.php#L87): ElseExpression - The method execute uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Command/ImportRadiogrammesCommand.php:114**](src/Command/ImportRadiogrammesCommand.php#L114): MissingImport - Missing class import via use statement (line '114', column '25').
- [ ] [**Command/ImportRadiogrammesCommand.php:115**](src/Command/ImportRadiogrammesCommand.php#L115): MissingImport - Missing class import via use statement (line '115', column '17').
- [ ] [**Command/ImportRadiogrammesCommand.php:135**](src/Command/ImportRadiogrammesCommand.php#L135): StaticAccess - Avoid using static access to class '\PhpOffice\PhpSpreadsheet\IOFactory' in method 'convertXlsToCsv'.
- [ ] [**Command/ImportRadiogrammesCommand.php:141**](src/Command/ImportRadiogrammesCommand.php#L141): MissingImport - Missing class import via use statement (line '141', column '23').
- [ ] [**Command/ImportRadiogrammesCommand.php:147**](src/Command/ImportRadiogrammesCommand.php#L147): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Command/SendLoanRemindersCommand.php:36**](src/Command/SendLoanRemindersCommand.php#L36): MissingImport - Missing class import via use statement (line '36', column '52').
- [ ] [**Command/SendLoanRemindersCommand.php:40**](src/Command/SendLoanRemindersCommand.php#L40): ElseExpression - The method execute uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/AccesController.php:31**](src/Controller/AccesController.php#L31): ExcessiveClassComplexity - The class AccesController has an overall complexity of 59 which is very high. The configured complexity threshold is 50.
- [ ] [**Controller/AccesController.php:48**](src/Controller/AccesController.php#L48): ShortVariable - Avoid variables with short names like $u. Configured minimum length is 3.
- [ ] [**Controller/AccesController.php:69**](src/Controller/AccesController.php#L69): ElseExpression - The method new uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/AccesController.php:74**](src/Controller/AccesController.php#L74): ElseExpression - The method new uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/AccesController.php:98**](src/Controller/AccesController.php#L98): CyclomaticComplexity - The method edit() has a Cyclomatic Complexity of 12. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/AccesController.php:116**](src/Controller/AccesController.php#L116): ElseExpression - The method edit uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/AccesController.php:162**](src/Controller/AccesController.php#L162): ElseExpression - The method delete uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/AccesController.php:218**](src/Controller/AccesController.php#L218): ShortVariable - Avoid variables with short names like $u. Configured minimum length is 3.
- [ ] [**Controller/AccesController.php:322**](src/Controller/AccesController.php#L322): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Controller/BoiteController.php:27**](src/Controller/BoiteController.php#L27): ExcessiveClassComplexity - The class BoiteController has an overall complexity of 58 which is very high. The configured complexity threshold is 50.
- [ ] [**Controller/BoiteController.php:27**](src/Controller/BoiteController.php#L27): CouplingBetweenObjects - The class BoiteController has a coupling between objects value of 23. Consider to reduce the number of dependencies to 13 or less.
- [ ] [**Controller/BoiteController.php:43**](src/Controller/BoiteController.php#L43): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Controller/BoiteController.php:62**](src/Controller/BoiteController.php#L62): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Controller/BoiteController.php:77**](src/Controller/BoiteController.php#L77): ShortVariable - Avoid variables with short names like $qr. Configured minimum length is 3.
- [ ] [**Controller/BoiteController.php:86**](src/Controller/BoiteController.php#L86): MissingImport - Missing class import via use statement (line '86', column '23').
- [ ] [**Controller/BoiteController.php:98**](src/Controller/BoiteController.php#L98): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/BoiteController.php:139**](src/Controller/BoiteController.php#L139): ElseExpression - The method soudureNew uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/BoiteController.php:165**](src/Controller/BoiteController.php#L165): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/BoiteController.php:177**](src/Controller/BoiteController.php#L177): ElseExpression - The method soudureEdit uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/BoiteController.php:203**](src/Controller/BoiteController.php#L203): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/BoiteController.php:215**](src/Controller/BoiteController.php#L215): ElseExpression - The method soudureDelete uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/BoiteController.php:230**](src/Controller/BoiteController.php#L230): ShortMethodName - Avoid using short method names like BoiteController::qr(). The configured minimum method name length is 3.
- [ ] [**Controller/BoiteController.php:244**](src/Controller/BoiteController.php#L244): CyclomaticComplexity - The method sortir() has a Cyclomatic Complexity of 13. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/BoiteController.php:244**](src/Controller/BoiteController.php#L244): NPathComplexity - The method sortir() has an NPath complexity of 1536. The configured NPath complexity threshold is 200.
- [ ] [**Controller/BoiteController.php:266**](src/Controller/BoiteController.php#L266): MissingImport - Missing class import via use statement (line '266', column '40').
- [ ] [**Controller/BoiteController.php:327**](src/Controller/BoiteController.php#L327): ElseExpression - The method retourner uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/BoiteController.php:329**](src/Controller/BoiteController.php#L329): MissingImport - Missing class import via use statement (line '329', column '67').
- [ ] [**Controller/BoiteController.php:329**](src/Controller/BoiteController.php#L329): MissingImport - Missing class import via use statement (line '329', column '101').
- [ ] [**Controller/BoiteController.php:342**](src/Controller/BoiteController.php#L342): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/BoiteController.php:356**](src/Controller/BoiteController.php#L356): CyclomaticComplexity - The method hydrateSoudure() has a Cyclomatic Complexity of 11. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/BoiteController.php:356**](src/Controller/BoiteController.php#L356): ShortVariable - Avoid variables with short names like $r. Configured minimum length is 3.
- [ ] [**Controller/BoiteController.php:359**](src/Controller/BoiteController.php#L359): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Controller/BoiteController.php:378**](src/Controller/BoiteController.php#L378): StaticAccess - Avoid using static access to class '\DateTime' in method 'hydrateSoudure'.
- [ ] [**Controller/BoiteController.php:410**](src/Controller/BoiteController.php#L410): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Controller/CampagneController.php:29**](src/Controller/CampagneController.php#L29): TooManyPublicMethods - The class CampagneController has 14 public methods. Consider refactoring CampagneController to keep number of public methods at 10 or less.
- [ ] [**Controller/CampagneController.php:29**](src/Controller/CampagneController.php#L29): ExcessiveClassComplexity - The class CampagneController has an overall complexity of 98 which is very high. The configured complexity threshold is 50.
- [ ] [**Controller/CampagneController.php:29**](src/Controller/CampagneController.php#L29): CouplingBetweenObjects - The class CampagneController has a coupling between objects value of 22. Consider to reduce the number of dependencies to 13 or less.
- [ ] [**Controller/CampagneController.php:50**](src/Controller/CampagneController.php#L50): ShortVariable - Avoid variables with short names like $c. Configured minimum length is 3.
- [ ] [**Controller/CampagneController.php:66**](src/Controller/CampagneController.php#L66): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/CampagneController.php:80**](src/Controller/CampagneController.php#L80): ElseExpression - The method new uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/CampagneController.php:118**](src/Controller/CampagneController.php#L118): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/CampagneController.php:136**](src/Controller/CampagneController.php#L136): ElseExpression - The method edit uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/CampagneController.php:206**](src/Controller/CampagneController.php#L206): ElseExpression - The method addBasket uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/CampagneController.php:217**](src/Controller/CampagneController.php#L217): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/CampagneController.php:224**](src/Controller/CampagneController.php#L224): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Controller/CampagneController.php:224**](src/Controller/CampagneController.php#L224): ShortVariable - Avoid variables with short names like $k. Configured minimum length is 3.
- [ ] [**Controller/CampagneController.php:256**](src/Controller/CampagneController.php#L256): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/CampagneController.php:293**](src/Controller/CampagneController.php#L293): ElseExpression - The method addSoudures uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/CampagneController.php:329**](src/Controller/CampagneController.php#L329): ElseExpression - The method affecter uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/CampagneController.php:367**](src/Controller/CampagneController.php#L367): CyclomaticComplexity - The method sortirSoudures() has a Cyclomatic Complexity of 13. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/CampagneController.php:367**](src/Controller/CampagneController.php#L367): NPathComplexity - The method sortirSoudures() has an NPath complexity of 1584. The configured NPath complexity threshold is 200.
- [ ] [**Controller/CampagneController.php:373**](src/Controller/CampagneController.php#L373): MissingImport - Missing class import via use statement (line '373', column '44').
- [ ] [**Controller/CampagneController.php:373**](src/Controller/CampagneController.php#L373): MissingImport - Missing class import via use statement (line '373', column '78').
- [ ] [**Controller/CampagneController.php:448**](src/Controller/CampagneController.php#L448): NPathComplexity - The method restituerSoudures() has an NPath complexity of 208. The configured NPath complexity threshold is 200.
- [ ] [**Controller/CampagneController.php:454**](src/Controller/CampagneController.php#L454): MissingImport - Missing class import via use statement (line '454', column '49').
- [ ] [**Controller/CampagneController.php:454**](src/Controller/CampagneController.php#L454): MissingImport - Missing class import via use statement (line '454', column '83').
- [ ] [**Controller/CampagneController.php:545**](src/Controller/CampagneController.php#L545): MissingImport - Missing class import via use statement (line '545', column '87').
- [ ] [**Controller/CampagneController.php:545**](src/Controller/CampagneController.php#L545): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Controller/CampagneController.php:581**](src/Controller/CampagneController.php#L581): ShortVariable - Avoid variables with short names like $k. Configured minimum length is 3.
- [ ] [**Controller/CampagneController.php:581**](src/Controller/CampagneController.php#L581): UnusedFormalParameter - Avoid unused parameters such as '$k'.
- [ ] [**Controller/CampagneController.php:639**](src/Controller/CampagneController.php#L639): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Controller/HomeController.php:16**](src/Controller/HomeController.php#L16): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Controller/HomeController.php:21**](src/Controller/HomeController.php#L21): LongVariable - Avoid excessively long variable names like $observationRepository. Keep variable name length under 20.
- [ ] [**Controller/HomeController.php:33**](src/Controller/HomeController.php#L33): ShortVariable - Avoid variables with short names like $c. Configured minimum length is 3.
- [ ] [**Controller/ImportController.php:25**](src/Controller/ImportController.php#L25): TooManyPublicMethods - The class ImportController has 14 public methods. Consider refactoring ImportController to keep number of public methods at 10 or less.
- [ ] [**Controller/ImportController.php:25**](src/Controller/ImportController.php#L25): ExcessiveClassComplexity - The class ImportController has an overall complexity of 59 which is very high. The configured complexity threshold is 50.
- [ ] [**Controller/ImportController.php:65**](src/Controller/ImportController.php#L65): IfStatementAssignment - Avoid assigning values to variables in if clauses and the like (line '109', column '14').
- [ ] [**Controller/ImportController.php:65**](src/Controller/ImportController.php#L65): CyclomaticComplexity - The method analyse() has a Cyclomatic Complexity of 14. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/ImportController.php:65**](src/Controller/ImportController.php#L65): NPathComplexity - The method analyse() has an NPath complexity of 2016. The configured NPath complexity threshold is 200.
- [ ] [**Controller/ImportController.php:135**](src/Controller/ImportController.php#L135): CyclomaticComplexity - The method erreursCorrection() has a Cyclomatic Complexity of 11. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/ImportController.php:135**](src/Controller/ImportController.php#L135): NPathComplexity - The method erreursCorrection() has an NPath complexity of 480. The configured NPath complexity threshold is 200.
- [ ] [**Controller/ImportController.php:157**](src/Controller/ImportController.php#L157): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Controller/ImportController.php:254**](src/Controller/ImportController.php#L254): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Controller/ImportController.php:274**](src/Controller/ImportController.php#L274): ElseExpression - The method rejets uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/ImportController.php:367**](src/Controller/ImportController.php#L367): UnusedLocalVariable - Avoid unused local variables such as '$label'.
- [ ] [**Controller/LotController.php:26**](src/Controller/LotController.php#L26): ExcessiveClassComplexity - The class LotController has an overall complexity of 72 which is very high. The configured complexity threshold is 50.
- [ ] [**Controller/LotController.php:26**](src/Controller/LotController.php#L26): CouplingBetweenObjects - The class LotController has a coupling between objects value of 17. Consider to reduce the number of dependencies to 13 or less.
- [ ] [**Controller/LotController.php:68**](src/Controller/LotController.php#L68): MissingImport - Missing class import via use statement (line '68', column '73').
- [ ] [**Controller/LotController.php:99**](src/Controller/LotController.php#L99): CyclomaticComplexity - The method sortirBoites() has a Cyclomatic Complexity of 14. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/LotController.php:99**](src/Controller/LotController.php#L99): NPathComplexity - The method sortirBoites() has an NPath complexity of 2880. The configured NPath complexity threshold is 200.
- [ ] [**Controller/LotController.php:119**](src/Controller/LotController.php#L119): MissingImport - Missing class import via use statement (line '119', column '48').
- [ ] [**Controller/LotController.php:119**](src/Controller/LotController.php#L119): MissingImport - Missing class import via use statement (line '119', column '86').
- [ ] [**Controller/LotController.php:121**](src/Controller/LotController.php#L121): MissingImport - Missing class import via use statement (line '121', column '40').
- [ ] [**Controller/LotController.php:185**](src/Controller/LotController.php#L185): CyclomaticComplexity - The method retournerBoites() has a Cyclomatic Complexity of 12. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/LotController.php:185**](src/Controller/LotController.php#L185): NPathComplexity - The method retournerBoites() has an NPath complexity of 896. The configured NPath complexity threshold is 200.
- [ ] [**Controller/LotController.php:194**](src/Controller/LotController.php#L194): MissingImport - Missing class import via use statement (line '194', column '44').
- [ ] [**Controller/LotController.php:194**](src/Controller/LotController.php#L194): MissingImport - Missing class import via use statement (line '194', column '78').
- [ ] [**Controller/LotController.php:280**](src/Controller/LotController.php#L280): CyclomaticComplexity - The method form() has a Cyclomatic Complexity of 13. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/LotController.php:280**](src/Controller/LotController.php#L280): NPathComplexity - The method form() has an NPath complexity of 541. The configured NPath complexity threshold is 200.
- [ ] [**Controller/LotController.php:300**](src/Controller/LotController.php#L300): ElseExpression - The method form uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/LotController.php:308**](src/Controller/LotController.php#L308): MissingImport - Missing class import via use statement (line '308', column '58').
- [ ] [**Controller/LotController.php:344**](src/Controller/LotController.php#L344): ShortVariable - Avoid variables with short names like $u. Configured minimum length is 3.
- [ ] [**Controller/LotController.php:356**](src/Controller/LotController.php#L356): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Controller/ObservationController.php:128**](src/Controller/ObservationController.php#L128): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Controller/PanierController.php:23**](src/Controller/PanierController.php#L23): CouplingBetweenObjects - The class PanierController has a coupling between objects value of 14. Consider to reduce the number of dependencies to 13 or less.
- [ ] [**Controller/PanierController.php:62**](src/Controller/PanierController.php#L62): CyclomaticComplexity - The method versLot() has a Cyclomatic Complexity of 14. The configured cyclomatic complexity threshold is 10.
- [ ] [**Controller/PanierController.php:62**](src/Controller/PanierController.php#L62): NPathComplexity - The method versLot() has an NPath complexity of 1792. The configured NPath complexity threshold is 200.
- [ ] [**Controller/PanierController.php:101**](src/Controller/PanierController.php#L101): ElseExpression - The method versLot uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/PanierController.php:146**](src/Controller/PanierController.php#L146): ElseExpression - The method add uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/PanierController.php:154**](src/Controller/PanierController.php#L154): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Controller/PanierController.php:221**](src/Controller/PanierController.php#L221): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Controller/PanierController.php:223**](src/Controller/PanierController.php#L223): MissingImport - Missing class import via use statement (line '223', column '38').
- [ ] [**Controller/RelanceController.php:24**](src/Controller/RelanceController.php#L24): CouplingBetweenObjects - The class RelanceController has a coupling between objects value of 16. Consider to reduce the number of dependencies to 13 or less.
- [ ] [**Controller/RelanceController.php:43**](src/Controller/RelanceController.php#L43): MissingImport - Missing class import via use statement (line '43', column '46').
- [ ] [**Controller/RelanceController.php:54**](src/Controller/RelanceController.php#L54): ElseExpression - The method index uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Controller/RelanceController.php:71**](src/Controller/RelanceController.php#L71): MissingImport - Missing class import via use statement (line '71', column '105').
- [ ] [**Controller/RelanceController.php:91**](src/Controller/RelanceController.php#L91): MissingImport - Missing class import via use statement (line '91', column '73').
- [ ] [**Controller/SecurityController.php:30**](src/Controller/SecurityController.php#L30): MissingImport - Missing class import via use statement (line '30', column '19').
- [ ] [**Controller/StatistiquesController.php:29**](src/Controller/StatistiquesController.php#L29): UnusedLocalVariable - Avoid unused local variables such as '$total'.
- [ ] [**Entity/Boite.php:28**](src/Entity/Boite.php#L28): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Boite.php:61**](src/Entity/Boite.php#L61): MissingImport - Missing class import via use statement (line '61', column '32').
- [ ] [**Entity/Campagne.php:36**](src/Entity/Campagne.php#L36): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Campagne.php:78**](src/Entity/Campagne.php#L78): MissingImport - Missing class import via use statement (line '78', column '32').
- [ ] [**Entity/Campagne.php:151**](src/Entity/Campagne.php#L151): MissingImport - Missing class import via use statement (line '151', column '64').
- [ ] [**Entity/Campagne.php:238**](src/Entity/Campagne.php#L238): ShortVariable - Avoid variables with short names like $s. Configured minimum length is 3.
- [ ] [**Entity/CampagneSoudure.php:26**](src/Entity/CampagneSoudure.php#L26): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Emprunt.php:18**](src/Entity/Emprunt.php#L18): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Emprunt.php:58**](src/Entity/Emprunt.php#L58): MissingImport - Missing class import via use statement (line '58', column '33').
- [ ] [**Entity/Emprunt.php:193**](src/Entity/Emprunt.php#L193): MissingImport - Missing class import via use statement (line '193', column '70').
- [ ] [**Entity/Lot.php:23**](src/Entity/Lot.php#L23): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Lot.php:152**](src/Entity/Lot.php#L152): MissingImport - Missing class import via use statement (line '152', column '82').
- [ ] [**Entity/Lot.php:190**](src/Entity/Lot.php#L190): ShortVariable - Avoid variables with short names like $n. Configured minimum length is 3.
- [ ] [**Entity/Lot.php:202**](src/Entity/Lot.php#L202): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Entity/Lot.php:208**](src/Entity/Lot.php#L208): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Entity/Mouvement.php:41**](src/Entity/Mouvement.php#L41): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Mouvement.php:67**](src/Entity/Mouvement.php#L67): MissingImport - Missing class import via use statement (line '67', column '32').
- [ ] [**Entity/Observation.php:30**](src/Entity/Observation.php#L30): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Observation.php:61**](src/Entity/Observation.php#L61): MissingImport - Missing class import via use statement (line '61', column '32').
- [ ] [**Entity/Observation.php:150**](src/Entity/Observation.php#L150): MissingImport - Missing class import via use statement (line '150', column '32').
- [ ] [**Entity/Radiogramme.php:12**](src/Entity/Radiogramme.php#L12): ExcessivePublicCount - The class Radiogramme has 51 public methods and attributes. Consider reducing the number of public items to 45 or less.
- [ ] [**Entity/Radiogramme.php:12**](src/Entity/Radiogramme.php#L12): TooManyFields - The class Radiogramme has 25 fields. Consider redesigning Radiogramme to keep the number of fields at 15 or less.
- [ ] [**Entity/Radiogramme.php:12**](src/Entity/Radiogramme.php#L12): ExcessiveClassComplexity - The class Radiogramme has an overall complexity of 52 which is very high. The configured complexity threshold is 50.
- [ ] [**Entity/Radiogramme.php:17**](src/Entity/Radiogramme.php#L17): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Radiogramme.php:35**](src/Entity/Radiogramme.php#L35): ShortVariable - Avoid variables with short names like $pp. Configured minimum length is 3.
- [ ] [**Entity/Radiogramme.php:59**](src/Entity/Radiogramme.php#L59): ShortVariable - Avoid variables with short names like $oi. Configured minimum length is 3.
- [ ] [**Entity/Radiogramme.php:65**](src/Entity/Radiogramme.php#L65): ShortVariable - Avoid variables with short names like $rf. Configured minimum length is 3.
- [ ] [**Entity/Radiogramme.php:161**](src/Entity/Radiogramme.php#L161): ShortVariable - Avoid variables with short names like $pp. Configured minimum length is 3.
- [ ] [**Entity/Radiogramme.php:257**](src/Entity/Radiogramme.php#L257): ShortVariable - Avoid variables with short names like $oi. Configured minimum length is 3.
- [ ] [**Entity/Radiogramme.php:281**](src/Entity/Radiogramme.php#L281): ShortVariable - Avoid variables with short names like $rf. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:12**](src/Entity/RadiogrammeError.php#L12): ExcessivePublicCount - The class RadiogrammeError has 70 public methods and attributes. Consider reducing the number of public items to 45 or less.
- [ ] [**Entity/RadiogrammeError.php:12**](src/Entity/RadiogrammeError.php#L12): TooManyFields - The class RadiogrammeError has 34 fields. Consider redesigning RadiogrammeError to keep the number of fields at 15 or less.
- [ ] [**Entity/RadiogrammeError.php:12**](src/Entity/RadiogrammeError.php#L12): ExcessiveClassComplexity - The class RadiogrammeError has an overall complexity of 71 which is very high. The configured complexity threshold is 50.
- [ ] [**Entity/RadiogrammeError.php:17**](src/Entity/RadiogrammeError.php#L17): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:35**](src/Entity/RadiogrammeError.php#L35): ShortVariable - Avoid variables with short names like $pp. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:59**](src/Entity/RadiogrammeError.php#L59): ShortVariable - Avoid variables with short names like $oi. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:65**](src/Entity/RadiogrammeError.php#L65): ShortVariable - Avoid variables with short names like $rf. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:121**](src/Entity/RadiogrammeError.php#L121): MissingImport - Missing class import via use statement (line '121', column '32').
- [ ] [**Entity/RadiogrammeError.php:194**](src/Entity/RadiogrammeError.php#L194): ShortVariable - Avoid variables with short names like $pp. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:290**](src/Entity/RadiogrammeError.php#L290): ShortVariable - Avoid variables with short names like $oi. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:314**](src/Entity/RadiogrammeError.php#L314): ShortVariable - Avoid variables with short names like $rf. Configured minimum length is 3.
- [ ] [**Entity/RadiogrammeError.php:546**](src/Entity/RadiogrammeError.php#L546): MissingImport - Missing class import via use statement (line '546', column '32').
- [ ] [**Entity/Relance.php:21**](src/Entity/Relance.php#L21): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/Relance.php:47**](src/Entity/Relance.php#L47): MissingImport - Missing class import via use statement (line '47', column '29').
- [ ] [**Entity/User.php:21**](src/Entity/User.php#L21): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Entity/User.php:54**](src/Entity/User.php#L54): MissingImport - Missing class import via use statement (line '54', column '32').
- [ ] [**Kernel.php:15**](src/Kernel.php#L15): UnusedPrivateMethod - Avoid unused private methods such as 'getAllowedEnvs'.
- [ ] [**Repository/BoiteRepository.php:31**](src/Repository/BoiteRepository.php#L31): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/BoiteRepository.php:35**](src/Repository/BoiteRepository.php#L35): ElseExpression - The method search uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Repository/BoiteRepository.php:93**](src/Repository/BoiteRepository.php#L93): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/CampagneRepository.php:28**](src/Repository/CampagneRepository.php#L28): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/EmpruntRepository.php:32**](src/Repository/EmpruntRepository.php#L32): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/EmpruntRepository.php:35**](src/Repository/EmpruntRepository.php#L35): MissingImport - Missing class import via use statement (line '35', column '41').
- [ ] [**Repository/EmpruntRepository.php:50**](src/Repository/EmpruntRepository.php#L50): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/EmpruntRepository.php:64**](src/Repository/EmpruntRepository.php#L64): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/LotRepository.php:91**](src/Repository/LotRepository.php#L91): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Repository/LotRepository.php:134**](src/Repository/LotRepository.php#L134): ShortVariable - Avoid variables with short names like $a. Configured minimum length is 3.
- [ ] [**Repository/LotRepository.php:134**](src/Repository/LotRepository.php#L134): ShortVariable - Avoid variables with short names like $b. Configured minimum length is 3.
- [ ] [**Repository/ObservationRepository.php:30**](src/Repository/ObservationRepository.php#L30): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/ObservationRepository.php:53**](src/Repository/ObservationRepository.php#L53): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/ObservationRepository.php:75**](src/Repository/ObservationRepository.php#L75): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/RadiogrammeErrorRepository.php:64**](src/Repository/RadiogrammeErrorRepository.php#L64): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/RadiogrammeErrorRepository.php:102**](src/Repository/RadiogrammeErrorRepository.php#L102): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/RadiogrammeErrorRepository.php:109**](src/Repository/RadiogrammeErrorRepository.php#L109): ElseExpression - The method qbUnresolved uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Repository/RadiogrammeRepository.php:42**](src/Repository/RadiogrammeRepository.php#L42): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/RadiogrammeRepository.php:84**](src/Repository/RadiogrammeRepository.php#L84): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/RadiogrammeRepository.php:125**](src/Repository/RadiogrammeRepository.php#L125): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/RadiogrammeRepository.php:146**](src/Repository/RadiogrammeRepository.php#L146): MissingImport - Missing class import via use statement (line '146', column '50').
- [ ] [**Repository/RadiogrammeRepository.php:147**](src/Repository/RadiogrammeRepository.php#L147): MissingImport - Missing class import via use statement (line '147', column '48').
- [ ] [**Repository/RadiogrammeRepository.php:159**](src/Repository/RadiogrammeRepository.php#L159): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Repository/RadiogrammeRepository.php:166**](src/Repository/RadiogrammeRepository.php#L166): ElseExpression - The method limiterSites uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/BasketService.php:21**](src/Services/BasketService.php#L21): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Services/BasketService.php:38**](src/Services/BasketService.php#L38): ElseExpression - The method add uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/BasketService.php:53**](src/Services/BasketService.php#L53): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Services/BasketService.php:89**](src/Services/BasketService.php#L89): ShortVariable - Avoid variables with short names like $qb. Configured minimum length is 3.
- [ ] [**Services/BasketService.php:109**](src/Services/BasketService.php#L109): ShortVariable - Avoid variables with short names like $id. Configured minimum length is 3.
- [ ] [**Services/Import/RadiogrammeImporter.php:20**](src/Services/Import/RadiogrammeImporter.php#L20): TooManyPublicMethods - The class RadiogrammeImporter has 12 public methods. Consider refactoring RadiogrammeImporter to keep number of public methods at 10 or less.
- [ ] [**Services/Import/RadiogrammeImporter.php:20**](src/Services/Import/RadiogrammeImporter.php#L20): ExcessiveClassComplexity - The class RadiogrammeImporter has an overall complexity of 61 which is very high. The configured complexity threshold is 50.
- [ ] [**Services/Import/RadiogrammeImporter.php:20**](src/Services/Import/RadiogrammeImporter.php#L20): CouplingBetweenObjects - The class RadiogrammeImporter has a coupling between objects value of 14. Consider to reduce the number of dependencies to 13 or less.
- [ ] [**Services/Import/RadiogrammeImporter.php:76**](src/Services/Import/RadiogrammeImporter.php#L76): CyclomaticComplexity - The method analyser() has a Cyclomatic Complexity of 17. The configured cyclomatic complexity threshold is 10.
- [ ] [**Services/Import/RadiogrammeImporter.php:76**](src/Services/Import/RadiogrammeImporter.php#L76): NPathComplexity - The method analyser() has an NPath complexity of 2630. The configured NPath complexity threshold is 200.
- [ ] [**Services/Import/RadiogrammeImporter.php:99**](src/Services/Import/RadiogrammeImporter.php#L99): ElseExpression - The method analyser uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/Import/RadiogrammeImporter.php:103**](src/Services/Import/RadiogrammeImporter.php#L103): ShortVariable - Avoid variables with short names like $h. Configured minimum length is 3.
- [ ] [**Services/Import/RadiogrammeImporter.php:219**](src/Services/Import/RadiogrammeImporter.php#L219): StaticAccess - Avoid using static access to class '\OpenSpout\Common\Entity\Cell' in method 'regrouper'.
- [ ] [**Services/Import/RadiogrammeImporter.php:219**](src/Services/Import/RadiogrammeImporter.php#L219): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Services/Import/RadiogrammeImporter.php:246**](src/Services/Import/RadiogrammeImporter.php#L246): CyclomaticComplexity - The method enregistrerRejets() has a Cyclomatic Complexity of 11. The configured cyclomatic complexity threshold is 10.
- [ ] [**Services/Import/RadiogrammeImporter.php:246**](src/Services/Import/RadiogrammeImporter.php#L246): NPathComplexity - The method enregistrerRejets() has an NPath complexity of 544. The configured NPath complexity threshold is 200.
- [ ] [**Services/Import/RadiogrammeImporter.php:248**](src/Services/Import/RadiogrammeImporter.php#L248): MissingImport - Missing class import via use statement (line '248', column '56').
- [ ] [**Services/Import/RadiogrammeImporter.php:358**](src/Services/Import/RadiogrammeImporter.php#L358): ElseExpression - The method exporterBase uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/Import/RadiogrammeImporter.php:377**](src/Services/Import/RadiogrammeImporter.php#L377): StaticAccess - Avoid using static access to class '\OpenSpout\Common\Entity\Cell' in method 'exporterBase'.
- [ ] [**Services/Import/RadiogrammeImporter.php:377**](src/Services/Import/RadiogrammeImporter.php#L377): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Services/Import/RadiogrammeImporter.php:438**](src/Services/Import/RadiogrammeImporter.php#L438): ShortVariable - Avoid variables with short names like $c. Configured minimum length is 3.
- [ ] [**Services/Import/RadiogrammeNormalizer.php:101**](src/Services/Import/RadiogrammeNormalizer.php#L101): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Services/Import/RadiogrammeNormalizer.php:105**](src/Services/Import/RadiogrammeNormalizer.php#L105): MissingImport - Missing class import via use statement (line '105', column '23').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:112**](src/Services/Import/RadiogrammeNormalizer.php#L112): MissingImport - Missing class import via use statement (line '112', column '27').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:120**](src/Services/Import/RadiogrammeNormalizer.php#L120): MissingImport - Missing class import via use statement (line '120', column '27').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:138**](src/Services/Import/RadiogrammeNormalizer.php#L138): MissingImport - Missing class import via use statement (line '138', column '23').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:150**](src/Services/Import/RadiogrammeNormalizer.php#L150): CyclomaticComplexity - The method parseDate() has a Cyclomatic Complexity of 16. The configured cyclomatic complexity threshold is 10.
- [ ] [**Services/Import/RadiogrammeNormalizer.php:150**](src/Services/Import/RadiogrammeNormalizer.php#L150): NPathComplexity - The method parseDate() has an NPath complexity of 1820. The configured NPath complexity threshold is 200.
- [ ] [**Services/Import/RadiogrammeNormalizer.php:154**](src/Services/Import/RadiogrammeNormalizer.php#L154): StaticAccess - Avoid using static access to class '\Normalizer' in method 'parseDate'.
- [ ] [**Services/Import/RadiogrammeNormalizer.php:185**](src/Services/Import/RadiogrammeNormalizer.php#L185): MissingImport - Missing class import via use statement (line '185', column '26').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:191**](src/Services/Import/RadiogrammeNormalizer.php#L191): MissingImport - Missing class import via use statement (line '191', column '29').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:194**](src/Services/Import/RadiogrammeNormalizer.php#L194): MissingImport - Missing class import via use statement (line '194', column '30').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:197**](src/Services/Import/RadiogrammeNormalizer.php#L197): MissingImport - Missing class import via use statement (line '197', column '29').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:202**](src/Services/Import/RadiogrammeNormalizer.php#L202): StaticAccess - Avoid using static access to class '\DateTime' in method 'parseDate'.
- [ ] [**Services/Import/RadiogrammeNormalizer.php:203**](src/Services/Import/RadiogrammeNormalizer.php#L203): StaticAccess - Avoid using static access to class '\DateTime' in method 'parseDate'.
- [ ] [**Services/Import/RadiogrammeNormalizer.php:210**](src/Services/Import/RadiogrammeNormalizer.php#L210): MissingImport - Missing class import via use statement (line '210', column '25').
- [ ] [**Services/Import/RadiogrammeNormalizer.php:222**](src/Services/Import/RadiogrammeNormalizer.php#L222): StaticAccess - Avoid using static access to class '\Normalizer' in method 'normalizeHeader'.
- [ ] [**Services/Import/SpreadsheetReader.php:23**](src/Services/Import/SpreadsheetReader.php#L23): ShortVariable - Avoid variables with short names like $v. Configured minimum length is 3.
- [ ] [**Services/Import/SpreadsheetReader.php:44**](src/Services/Import/SpreadsheetReader.php#L44): MissingImport - Missing class import via use statement (line '44', column '25').
- [ ] [**Services/Import/SpreadsheetReader.php:63**](src/Services/Import/SpreadsheetReader.php#L63): StaticAccess - Avoid using static access to class '\PhpOffice\PhpSpreadsheet\IOFactory' in method 'rows'.
- [ ] [**Services/ImportDataService.php:16**](src/Services/ImportDataService.php#L16): ExcessiveClassComplexity - The class ImportDataService has an overall complexity of 89 which is very high. The configured complexity threshold is 50.
- [ ] [**Services/ImportDataService.php:24**](src/Services/ImportDataService.php#L24): LongVariable - Avoid excessively long variable names like $radiogrammeRepository. Keep variable name length under 20.
- [ ] [**Services/ImportDataService.php:25**](src/Services/ImportDataService.php#L25): LongVariable - Avoid excessively long variable names like $radiogrammeErrorRepository. Keep variable name length under 20.
- [ ] [**Services/ImportDataService.php:31**](src/Services/ImportDataService.php#L31): CyclomaticComplexity - The method importData() has a Cyclomatic Complexity of 13. The configured cyclomatic complexity threshold is 10.
- [ ] [**Services/ImportDataService.php:31**](src/Services/ImportDataService.php#L31): NPathComplexity - The method importData() has an NPath complexity of 306. The configured NPath complexity threshold is 200.
- [ ] [**Services/ImportDataService.php:31**](src/Services/ImportDataService.php#L31): ExcessiveMethodLength - The method importData() has 211 lines of code. Current threshold is set to 100. Avoid really long methods.
- [ ] [**Services/ImportDataService.php:74**](src/Services/ImportDataService.php#L74): LongVariable - Avoid excessively long variable names like $processedUniqueValues. Keep variable name length under 20.
- [ ] [**Services/ImportDataService.php:77**](src/Services/ImportDataService.php#L77): LongVariable - Avoid excessively long variable names like $successfullyImportedValues. Keep variable name length under 20.
- [ ] [**Services/ImportDataService.php:143**](src/Services/ImportDataService.php#L143): MissingImport - Missing class import via use statement (line '143', column '33').
- [ ] [**Services/ImportDataService.php:172**](src/Services/ImportDataService.php#L172): ElseExpression - The method importData uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:218**](src/Services/ImportDataService.php#L218): LongVariable - Avoid excessively long variable names like $successfullyImportedCount. Keep variable name length under 20.
- [ ] [**Services/ImportDataService.php:247**](src/Services/ImportDataService.php#L247): UnusedPrivateMethod - Avoid unused private methods such as 'processBatch'.
- [ ] [**Services/ImportDataService.php:247**](src/Services/ImportDataService.php#L247): UnusedFormalParameter - Avoid unused parameters such as '$progressBar'.
- [ ] [**Services/ImportDataService.php:264**](src/Services/ImportDataService.php#L264): ShortVariable - Avoid variables with short names like $em. Configured minimum length is 3.
- [ ] [**Services/ImportDataService.php:345**](src/Services/ImportDataService.php#L345): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Services/ImportDataService.php:420**](src/Services/ImportDataService.php#L420): ElseExpression - The method createOrUpdateRadiogramme uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:437**](src/Services/ImportDataService.php#L437): MissingImport - Missing class import via use statement (line '437', column '23').
- [ ] [**Services/ImportDataService.php:444**](src/Services/ImportDataService.php#L444): MissingImport - Missing class import via use statement (line '444', column '23').
- [ ] [**Services/ImportDataService.php:471**](src/Services/ImportDataService.php#L471): ElseExpression - The method createOrUpdateRadiogramme uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:494**](src/Services/ImportDataService.php#L494): ElseExpression - The method getExecutionTime uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:505**](src/Services/ImportDataService.php#L505): CyclomaticComplexity - The method persistErrors() has a Cyclomatic Complexity of 29. The configured cyclomatic complexity threshold is 10.
- [ ] [**Services/ImportDataService.php:505**](src/Services/ImportDataService.php#L505): NPathComplexity - The method persistErrors() has an NPath complexity of 589992. The configured NPath complexity threshold is 200.
- [ ] [**Services/ImportDataService.php:505**](src/Services/ImportDataService.php#L505): ExcessiveMethodLength - The method persistErrors() has 182 lines of code. Current threshold is set to 100. Avoid really long methods.
- [ ] [**Services/ImportDataService.php:522**](src/Services/ImportDataService.php#L522): LongVariable - Avoid excessively long variable names like $processedUniqueValues. Keep variable name length under 20.
- [ ] [**Services/ImportDataService.php:529**](src/Services/ImportDataService.php#L529): UnusedLocalVariable - Avoid unused local variables such as '$index'.
- [ ] [**Services/ImportDataService.php:562**](src/Services/ImportDataService.php#L562): ElseExpression - The method persistErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:572**](src/Services/ImportDataService.php#L572): ElseExpression - The method persistErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:585**](src/Services/ImportDataService.php#L585): ElseExpression - The method persistErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:595**](src/Services/ImportDataService.php#L595): ElseExpression - The method persistErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:610**](src/Services/ImportDataService.php#L610): MissingImport - Missing class import via use statement (line '610', column '41').
- [ ] [**Services/ImportDataService.php:627**](src/Services/ImportDataService.php#L627): ElseExpression - The method persistErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:650**](src/Services/ImportDataService.php#L650): ElseExpression - The method persistErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:674**](src/Services/ImportDataService.php#L674): ElseExpression - The method persistErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/ImportDataService.php:715**](src/Services/ImportDataService.php#L715): ElseExpression - The method bulkInsertErrors uses an else expression. Else clauses are basically not necessary and you can simplify the code by not using them.
- [ ] [**Services/PurgeService.php:88**](src/Services/PurgeService.php#L88): UnusedFormalParameter - Avoid unused parameters such as '$site'.
- [ ] [**Services/PurgeService.php:96**](src/Services/PurgeService.php#L96): MissingImport - Missing class import via use statement (line '96', column '34').
- [ ] [**Services/RelanceService.php:38**](src/Services/RelanceService.php#L38): BooleanArgumentFlag - The method envoyerDues has a boolean flag argument $simulation, which is a certain sign of a Single Responsibility Principle violation.
- [ ] [**Services/RelanceService.php:92**](src/Services/RelanceService.php#L92): ShortVariable - Avoid variables with short names like $a. Configured minimum length is 3.
- [ ] [**Services/RelanceService.php:92**](src/Services/RelanceService.php#L92): ShortVariable - Avoid variables with short names like $b. Configured minimum length is 3.
- [ ] [**Services/RelanceService.php:207**](src/Services/RelanceService.php#L207): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Services/SortieMailer.php:46**](src/Services/SortieMailer.php#L46): ShortVariable - Avoid variables with short names like $b. Configured minimum length is 3.
- [ ] [**Services/SortieMailer.php:53**](src/Services/SortieMailer.php#L53): ShortVariable - Avoid variables with short names like $u. Configured minimum length is 3.
- [ ] [**Services/SortieMailer.php:59**](src/Services/SortieMailer.php#L59): ShortVariable - Avoid variables with short names like $e. Configured minimum length is 3.
- [ ] [**Services/StatsService.php:32**](src/Services/StatsService.php#L32): CyclomaticComplexity - The method parSite() has a Cyclomatic Complexity of 11. The configured cyclomatic complexity threshold is 10.
- [ ] [**Services/StatsService.php:32**](src/Services/StatsService.php#L32): NPathComplexity - The method parSite() has an NPath complexity of 324. The configured NPath complexity threshold is 200.
- [ ] [**Services/StatsService.php:32**](src/Services/StatsService.php#L32): ExcessiveMethodLength - The method parSite() has 103 lines of code. Current threshold is set to 100. Avoid really long methods.
- [ ] [**Services/StatsService.php:81**](src/Services/StatsService.php#L81): MissingImport - Missing class import via use statement (line '81', column '33').
- [ ] [**Services/StatsService.php:148**](src/Services/StatsService.php#L148): ShortVariable - Avoid variables with short names like $r. Configured minimum length is 3.
### Code dupliqué détecté par PHPCPD

- [ ] **Duplication entre fichiers** :

  ```
Found 2 code clones with 233 duplicated lines in 2 files:

  - [src/Entity/Radiogramme.php:209-385 (176 lines)](src/Entity/Radiogramme.php#L209-L385) [inconsistent]
  - [src/Entity/Radiogramme.php:12-69 (57 lines)](src/Entity/Radiogramme.php#L12-L69) [inconsistent]
  ```


