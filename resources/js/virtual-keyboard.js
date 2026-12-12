document.addEventListener('DOMContentLoaded', () => {
    initGlobalVirtualKeyboard();
});

function initGlobalVirtualKeyboard() {
    const dock = document.getElementById('vkOskDock');
    const toggleBtn = document.getElementById('vkToggleOskBtn');
    const closeBtn = document.getElementById('vkOskCloseBtn');
    const keysContainer = document.getElementById('vkImeKeys');
    const layoutSelect = document.getElementById('vkImeLayoutSelect');
    const targetLabel = document.getElementById('vkOskTargetLabel');

    const pinyinBar = document.getElementById('vkOskPinyinBar');
    const pinyinBufferEl = document.getElementById('vkOskPinyinBuffer');
    const candidatesEl = document.getElementById('vkOskCandidates');
    const clearBufferBtn = document.getElementById('vkOskClearBuffer');

    if (!dock || !keysContainer || !layoutSelect) return;

    const PINYIN_DICT = {
        a: ['啊', '阿'], ai: ['爱', '矮', '挨', '哎'], an: ['安', '按', '暗', '岸'],
        ba: ['爸', '八', '把', '吧', '拔', '罢'], bai: ['白', '百', '摆', '败'],
        ban: ['班', '半', '办', '板', '搬'], bang: ['帮', '棒', '旁'],
        bao: ['包', '报', '抱', '饱', '保'], bei: ['杯', '北', '被', '背', '悲'],
        ben: ['本', '笨'], bi: ['笔', '比', '鼻', '必', '闭'],
        bian: ['边', '变', '便', '遍'], biao: ['表', '标'], bie: ['别'],
        bing: ['冰', '病', '饼'], bu: ['不', '步', '部', '布', '补'],
        cai: ['菜', '才', '猜'], can: ['餐', '参'], cao: ['草', '操'],
        cha: ['茶', '查', '差'], chang: ['长', '唱', '常', '场'], che: ['车'],
        chi: ['吃', '迟', '尺'], chong: ['虫', '重'], chu: ['出', '初', '除', '厨'],
        chuan: ['穿', '船', '串'], chuang: ['床', '窗'], chun: ['春'],
        ci: ['词', '次', '磁'], cong: ['从', '聪'], cuo: ['错', '措'],
        da: ['大', '打', '答', '达'], dai: ['带', '戴', '代', '袋'],
        dan: ['但', '蛋', '单', '担'], dang: ['当'], dao: ['到', '道', '刀', '倒', '岛'],
        de: ['的', '得', '地'], deng: ['等', '灯'], di: ['弟', '第', '地', '低', '底'],
        dian: ['电', '点', '店'], diao: ['掉', '钓'], ding: ['订', '定', '顶'],
        dong: ['东', '懂', '冬', '动'], dou: ['都', '豆', '斗'],
        du: ['读', '度', '肚', '独'], duan: ['短', '段', '断'], dui: ['对', '队'],
        duo: ['多', '朵', '躲'], e: ['饿', '鹅', '恶', '额'], er: ['二', '儿', '耳', '而'],
        fa: ['发', '法', '罚'], fan: ['饭', '反', '翻', '烦'], fang: ['房', '放', '方', '防'],
        fei: ['飞', '非', '肥', '费'], fen: ['分', '份', '粉'], feng: ['风', '封', '丰'],
        fu: ['父', '服', '福', '副', '富'], gai: ['该', '改', '盖'],
        gan: ['干', '敢', '感', '赶'], gang: ['刚', '钢', '港'], gao: ['高', '告', '糕'],
        ge: ['个', '哥', '歌', '各', '格'], gei: ['给'], gen: ['跟', '根'], geng: ['更'],
        gong: ['工', '公', '共', '功'], gou: ['狗', '够', '购'], gu: ['古', '故', '姑', '骨'],
        gua: ['瓜', '刮', '挂'], guan: ['关', '馆', '管', '惯'], gui: ['贵', '鬼', '柜'],
        guo: ['国', '果', '过', '锅'], hai: ['还', '海', '孩', '害'],
        han: ['汉', '寒', '汗'], hao: ['好', '号'], he: ['和', '喝', '河', '合', '盒'],
        hei: ['黑'], hen: ['很', '恨'], hong: ['红', '宏'], hou: ['后', '候', '猴'],
        hu: ['虎', '湖', '护', '互'], hua: ['花', '画', '话', '化', '滑'],
        huai: ['坏', '怀'], huan: ['欢', '还', '换', '环'], huang: ['黄', '皇', '慌'],
        hui: ['会', '回', '灰', '汇'], hun: ['婚', '混'], huo: ['火', '活', '或', '货'],
        ji: ['几', '机', '鸡', '记', '级', '极', '急', '寄'], jia: ['家', '加', '假', '架', '价'],
        jian: ['见', '间', '件', '健', '简'], jiang: ['讲', '江', '奖', '降'],
        jiao: ['叫', '教', '脚', '角', '饺', '交'], jie: ['姐', '借', '接', '节', '街', '结'],
        jin: ['今', '进', '近', '斤', '金'], jing: ['京', '经', '睛', '静', '净'],
        jiu: ['九', '就', '久', '旧', '酒'], ju: ['句', '举', '局', '橘'],
        jue: ['觉', '决'], jun: ['军', '均'], ka: ['咖', '卡'], kai: ['开'],
        kan: ['看'], kao: ['考', '烤', '靠'], ke: ['课', '可', '渴', '客', '刻'],
        ken: ['肯'], kong: ['空', '恐'], kou: ['口', '扣'], ku: ['哭', '苦', '裤'],
        kuai: ['快', '块', '筷'], kuan: ['宽', '款'], kuang: ['况', '矿'],
        kun: ['困'], kuo: ['扩', '阔'], la: ['辣', '拉', '啦'], lai: ['来'],
        lan: ['蓝', '懒', '篮'], lang: ['狼', '浪'], lao: ['老', '劳'],
        le: ['了', '乐'], lei: ['累', '类', '泪'], leng: ['冷'],
        li: ['里', '离', '礼', '李', '力', '立', '历'], lian: ['脸', '练', '连', '联'],
        liang: ['两', '亮', '辆', '凉'], liao: ['聊', '了'], lie: ['列', '烈'],
        lin: ['林', '邻'], ling: ['零', '灵', '领', '另'], liu: ['六', '留', '流', '刘'],
        long: ['龙', '笼'], lou: ['楼', '漏'], lu: ['路', '绿', '录', '陆'],
        luan: ['乱'], lue: ['略'], lun: ['轮', '论'], luo: ['落', '罗'], lv: ['绿', '旅'],
        ma: ['妈', '马', '吗', '骂', '麻', '嘛'], mai: ['买', '卖', '麦'],
        man: ['慢', '满', '曼'], mang: ['忙', '盲'], mao: ['猫', '毛', '帽', '冒'],
        me: ['么'], mei: ['没', '每', '美', '妹', '媒'], men: ['们', '门'],
        meng: ['梦', '猛'], mi: ['米', '迷', '密'], mian: ['面', '棉', '免'],
        miao: ['秒', '庙', '妙'], min: ['民', '敏'], ming: ['名', '明', '命'],
        mo: ['摸', '末', '墨'], mou: ['某'], mu: ['目', '木', '母', '牧'],
        na: ['那', '哪', '拿', '呐'], nai: ['奶', '耐'], nan: ['男', '南', '难'],
        nao: ['脑', '闹'], ne: ['呢'], nei: ['内', '那'], neng: ['能'],
        ni: ['你', '泥', '拟'], nian: ['年', '念', '粘'], niao: ['鸟', '尿'],
        nin: ['您'], ning: ['宁', '凝'], niu: ['牛', '扭'], nong: ['农', '弄'],
        nu: ['努', '怒', '女'], nuan: ['暖'], nv: ['女'], ou: ['欧', '偶'],
        pa: ['怕', '爬'], pai: ['排', '拍', '派'], pan: ['盘', '盼', '判'],
        pang: ['胖', '旁'], pao: ['跑', '泡', '炮'], pei: ['陪', '配', '赔'],
        pen: ['盆', '喷'], peng: ['朋', '友', '碰'], pi: ['皮', '啤', '匹'],
        pian: ['片', '篇', '便', '骗'], piao: ['票', '漂'], pin: ['品', '拼'],
        ping: ['平', '苹', '瓶', '评'], po: ['破', '婆'], pu: ['普', '铺', '葡'],
        qi: ['七', '起', '气', '期', '骑', '奇', '妻', '汽'],
        qian: ['前', '钱', '千', '铅', '浅', '签'], qiang: ['墙', '强', '抢'],
        qiao: ['桥', '敲', '巧'], qie: ['切', '且'], qin: ['亲', '琴', '勤'],
        qing: ['请', '晴', '轻', '清', '情'], qiong: ['穷'], qiu: ['秋', '球', '求'],
        qu: ['去', '取', '趣', '区'], quan: ['全', '劝', '泉'], que: ['却', '缺', '确'],
        qun: ['裙', '群'], ran: ['然', '燃'], rang: ['让'], re: ['热'],
        ren: ['人', '认', '任', '忍'], reng: ['扔', '仍'], ri: ['日'],
        rong: ['容', '易', '融'], rou: ['肉', '柔'], ru: ['如', '入', '乳'],
        ruan: ['软'], rui: ['瑞', '锐'], run: ['润'], ruo: ['弱', '若'],
        sa: ['撒', '洒'], sai: ['赛'], san: ['三', '伞', '散'],
        sang: ['丧', '嗓'], sao: ['扫', '嫂'], se: ['色', '涩'], sen: ['森'],
        sha: ['沙', '杀', '傻'], shai: ['晒'], shan: ['山', '衫', '善', '闪'],
        shang: ['上', '商', '伤', '赏'], shao: ['少', '烧', '绍'],
        she: ['舌', '蛇', '舍', '设', '社'], shei: ['谁'], shen: ['什', '身', '深', '神'],
        sheng: ['生', '声', '升', '省', '胜'],
        shi: ['是', '十', '时', '师', '事', '识', '实', '使', '始', '市', '试'],
        shou: ['手', '瘦', '受', '收', '首', '售'], shu: ['书', '树', '数', '熟', '暑', '鼠', '输'],
        shua: ['刷', '耍'], shuai: ['帅', '摔'], shuang: ['双', '爽'],
        shui: ['水', '谁', '睡', '税'], shun: ['顺', '瞬'], shuo: ['说', '话'],
        si: ['四', '死', '思', '司', '丝'], song: ['送', '松', '宋'],
        sou: ['搜', '嗽'], su: ['苏', '诉', '速', '素'], suan: ['酸', '算'],
        sui: ['岁', '碎', '随', '虽'], sun: ['孙', '损'], suo: ['所', '锁', '缩'],
        ta: ['他', '她', '它', '塔', '踏'], tai: ['太', '台', '抬', '态'],
        tan: ['谈', '弹', '汤', '叹'], tang: ['汤', '糖', '躺', '堂'],
        tao: ['套', '逃', '讨', '桃'], te: ['特', '别'], teng: ['疼', '腾'],
        ti: ['踢', '题', '体', '提', '替'], tian: ['天', '甜', '田', '填'],
        tiao: ['条', '跳', '挑'], tie: ['铁', '贴'], ting: ['听', '停', '厅', '挺'],
        tong: ['同', '通', '痛', '桶'], tou: ['头', '偷', '投', '透'],
        tu: ['图', '土', '兔', '吐', '突'], tuan: ['团'], tui: ['腿', '推', '退'],
        tun: ['吞'], tuo: ['脱', '拖', '托'], wa: ['袜', '挖', '哇'],
        wai: ['外', '歪'], wan: ['晚', '玩', '碗', '万', '完', '弯'],
        wang: ['王', '忘', '往', '望', '网'], wei: ['为', '位', '喂', '味', '卫', '微', '围'],
        wen: ['问', '文', '温', '闻', '吻'], wo: ['我', '握', '卧'],
        wu: ['五', '午', '物', '无', '屋', '舞', '误'],
        xi: ['西', '洗', '喜', '习', '息', '细', '系', '吸'], xia: ['下', '夏', '吓', '瞎'],
        xian: ['先', '现', '线', '显', '险', '鲜'], xiang: ['想', '向', '像', '香', '响', '箱', '相'],
        xiao: ['小', '笑', '校', '消', '效'], xie: ['写', '谢', '鞋', '些', '斜'],
        xin: ['新', '心', '信', '辛'], xing: ['星', '行', '醒', '姓', '兴', '性'],
        xiong: ['兄', '胸', '熊'], xiu: ['休', '修', '羞'], xu: ['需', '须', '许', '续'],
        xuan: ['选', '宣'], xue: ['学', '雪', '血'], xun: ['寻', '训', '迅'],
        ya: ['牙', '鸭', '压', '呀'], yan: ['眼', '颜', '演', '盐', '研', '严'],
        yang: ['羊', '阳', '样', '养', '洋'], yao: ['要', '药', '咬', '腰', '摇'],
        ye: ['也', '爷', '夜', '叶', '业'],
        yi: ['一', '医', '衣', '椅', '以', '已', '意', '易', '议', '移'],
        yin: ['因', '音', '银', '引', '饮', '印'], ying: ['英', '影', '应', '硬', '迎'],
        yong: ['用', '泳', '永', '勇'], you: ['有', '右', '又', '友', '游', '邮', '油'],
        yu: ['鱼', '雨', '语', '与', '育', '遇', '预', '玉'],
        yuan: ['远', '元', '园', '员', '原', '愿', '院'], yue: ['月', '越', '阅', '约'],
        yun: ['云', '运', '允'], za: ['杂', '砸'], zai: ['在', '再', '载'],
        zan: ['咱', '赞'], zang: ['脏', '葬'], zao: ['早', '造', '澡', '糟'],
        ze: ['责', '则', '择'], zen: ['怎', '么'], zeng: ['增', '赠'],
        zha: ['炸', '扎'], zhai: ['窄', '摘', '债'], zhan: ['站', '占', '战', '展'],
        zhang: ['张', '长', '章', '掌', '账'], zhao: ['找', '照', '着', '招'],
        zhe: ['这', '者', '折'], zhen: ['真', '针', '阵', '震'],
        zheng: ['正', '整', '证', '争', '政'],
        zhi: ['只', '知', '纸', '指', '直', '值', '职', '止', '制'],
        zhong: ['中', '国', '重', '种', '钟', '终'], zhou: ['周', '洲', '粥', '轴'],
        zhu: ['住', '猪', '主', '助', '注', '祝', '竹'], zhua: ['抓'],
        zhuan: ['专', '转', '赚'], zhuang: ['装', '撞', '壮', '状'],
        zhui: ['追', '坠'], zhun: ['准'], zhuo: ['桌', '子', '捉'],
        zi: ['字', '子', '自', '紫', '资'], zong: ['总', '宗', '纵'],
        zou: ['走', '奏'], zu: ['租', '足', '组', '祖', '族'], zuan: ['钻'],
        zui: ['最', '嘴', '醉', '罪'], zun: ['尊', '遵'], zuo: ['做', '坐', '左', '作', '座', '昨'],
    };

    const LAYOUTS = {
        mandarin: [
            ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'],
            ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l'],
            ['z', 'x', 'c', 'v', 'b', 'n', 'm', '？', '。', '，', '、'],
        ],
        pinyin_tone: [
            ['ā', 'á', 'ǎ', 'à', 'a', 'ē', 'é', 'ě', 'è', 'e'],
            ['ī', 'í', 'ǐ', 'ì', 'i', 'ō', 'ó', 'ǒ', 'ò', 'o'],
            ['ū', 'ú', 'ǔ', 'ù', 'u', 'ǖ', 'ǘ', 'ǚ', 'ǜ', 'ü'],
            ['·', 'vs', '？', '。', '，', '……'],
        ],
        hiragana: [
            ['あ', 'い', 'う', 'え', 'お', 'か', 'き', 'く', 'け', 'こ', 'さ', 'し', 'す', 'せ', 'そ'],
            ['た', 'ち', 'つ', 'て', 'と', 'な', 'に', 'ぬ', 'ね', 'の', 'は', 'ひ', 'ふ', 'へ', 'ほ'],
            ['ま', 'み', 'む', 'め', 'も', 'や', 'ゆ', 'よ', 'ら', 'り', 'る', 'れ', 'ろ', 'わ', 'を', 'ん'],
            ['が', 'ぎ', 'ぐ', 'げ', 'ご', 'ざ', 'じ', 'ず', 'ぜ', 'ぞ', 'だ', 'ぢ', 'づ', 'で', 'ど'],
            ['ば', 'び', 'ぶ', 'べ', 'ぼ', 'ぱ', 'ぴ', 'ぷ', 'ぺ', 'ぽ', 'っ', 'ゃ', 'ゅ', 'ょ', 'ー', '。', '、'],
        ],
        katakana: [
            ['ア', 'イ', 'ウ', 'エ', 'オ', 'カ', 'キ', 'ク', 'ケ', 'コ', 'サ', 'シ', 'ス', 'セ', 'ソ'],
            ['タ', 'チ', 'ツ', 'テ', 'ト', 'ナ', 'ニ', 'ヌ', 'ネ', 'ノ', 'ハ', 'ヒ', 'フ', 'ヘ', 'ホ'],
            ['マ', 'ミ', 'ム', 'メ', 'モ', 'ヤ', 'ユ', 'ヨ', 'ラ', 'リ', 'ル', 'レ', 'ロ', 'ワ', 'ヲ', 'ン'],
            ['ガ', 'ギ', 'グ', 'ゲ', 'ゴ', 'ザ', 'ジ', 'ズ', 'ゼ', 'ゾ', 'ダ', 'ヂ', 'ヅ', 'デ', 'ド'],
            ['バ', 'ビ', 'ブ', 'ベ', 'ボ', 'パ', 'ピ', 'プ', 'ペ', 'ポ', 'ッ', 'ャ', 'ュ', 'ョ', 'ー', '・'],
        ],
        hangul: [
            ['ㅂ', 'ㅈ', 'ㄷ', 'ㄱ', 'ㅅ', 'ㅛ', 'ㅕ', 'ㅑ', 'ㅐ', 'ㅔ'],
            ['ㅁ', 'ㄴ', 'ㅇ', 'ㄹ', 'ㅎ', 'ㅗ', 'ㅓ', 'ㅏ', 'ㅣ'],
            ['ㅋ', 'ㅌ', 'ㅊ', 'ㅍ', 'ㅠ', 'ㅜ', 'ㅡ', 'ㅃ', 'ㅉ', 'ㄸ', 'ㄲ', 'ㅆ', 'ㅒ', 'ㅖ'],
        ],
        arab: [
            ['ض', 'ص', 'ث', 'ق', 'ف', 'غ', 'ع', 'ه', 'خ', 'ح', 'ج', 'د'],
            ['ش', 'س', 'ي', 'ب', 'ل', 'ا', 'ت', 'ن', 'م', 'ك', 'ط'],
            ['ئ', 'ء', 'ؤ', 'ر', 'لا', 'ى', 'ة', 'و', 'ز', 'ظ', 'ذ', 'أ', 'إ', 'آ'],
            ['َ', 'ِ', 'ُ', 'ً', 'ٍ', 'ٌ', 'ْ', 'ّ', '؟', '،'],
        ],
        rusia: [
            ['й', 'ц', 'у', 'к', 'е', 'н', 'г', 'ш', 'щ', 'з', 'х', 'ъ'],
            ['ф', 'ы', 'в', 'а', 'п', 'р', 'о', 'л', 'д', 'ж', 'э'],
            ['я', 'ч', 'с', 'м', 'и', 'т', 'ь', 'б', 'ю', 'ё'],
            ['А', 'Б', 'В', 'Г', 'Д', 'Е', 'Ё', 'Ж', 'З', 'И', 'Й', 'К', 'Л', 'М', 'Н', 'О', 'П', 'Р', 'С', 'Т', 'У', 'Ф', 'Х', 'Ц', 'Ч', 'Ш', 'Щ', 'Ы', 'Э', 'Ю', 'Я'],
        ],
        europe: [
            ['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü', 'é', 'è', 'ê', 'ë'],
            ['à', 'â', 'ç', 'î', 'ï', 'ô', 'ù', 'û', 'œ', 'á', 'í'],
            ['ó', 'ú', 'ñ', 'Ñ', '¿', '¡', 'ì', 'ò', '«', '»'],
        ],
    };

    const CHO = ['ㄱ', 'ㄲ', 'ㄴ', 'ㄷ', 'ㄸ', 'ㄹ', 'ㅁ', 'ㅂ', 'ㅃ', 'ㅅ', 'ㅆ', 'ㅇ', 'ㅈ', 'ㅉ', 'ㅊ', 'ㅋ', 'ㅌ', 'ㅍ', 'ㅎ'];
    const JUNG = ['ㅏ', 'ㅐ', 'ㅑ', 'ㅒ', 'ㅓ', 'ㅔ', 'ㅕ', 'ㅖ', 'ㅗ', 'ㅘ', 'ㅙ', 'ㅚ', 'ㅛ', 'ㅜ', 'ㅝ', 'ㅞ', 'ㅟ', 'ㅠ', 'ㅡ', 'ㅢ', 'ㅣ'];
    const JONG = ['', 'ㄱ', 'ㄲ', 'ㄳ', 'ㄴ', 'ㄵ', 'ㄶ', 'ㄷ', 'ㄹ', 'ㄺ', 'ㄻ', 'ㄼ', 'ㄽ', 'ㄾ', 'ㄿ', 'ㅀ', 'ㅁ', 'ㅂ', 'ㅄ', 'ㅅ', 'ㅆ', 'ㅇ', 'ㅈ', 'ㅊ', 'ㅋ', 'ㅌ', 'ㅍ', 'ㅎ'];

    let activeInput = null;
    let pinyinBuffer = '';

    document.addEventListener('focusin', (event) => {
        if (event.target.matches('input[type="text"], textarea')) {
            activeInput = event.target;
            if (targetLabel) {
                const label =
                    activeInput.closest('div')?.querySelector('label')?.textContent?.replace('*', '').trim() ||
                    activeInput.placeholder ||
                    'Kolom Teks';
                targetLabel.textContent = `Target: ${label.slice(0, 28)}`;
            }
        }
    });

    function getTargetInput() {
        if (!activeInput || !document.body.contains(activeInput)) {
            activeInput = document.querySelector('form input[type="text"], form textarea');
        }
        return activeInput;
    }

    function dispatchInputEvents(el) {
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function insertText(str) {
        const input = getTargetInput();
        if (!input) return;

        input.focus();
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? input.value.length;
        input.value = input.value.slice(0, start) + str + input.value.slice(end);
        const pos = start + str.length;
        input.setSelectionRange(pos, pos);
        dispatchInputEvents(input);
    }

    function insertHangulJamo(jamo) {
        const input = getTargetInput();
        if (!input) return;

        input.focus();
        const pos = input.selectionStart ?? input.value.length;
        const before = input.value.slice(0, pos);
        const after = input.value.slice(pos);
        const lastChar = before.slice(-1);
        const code = lastChar.charCodeAt(0);

        const choIdx = CHO.indexOf(jamo);
        const jungIdx = JUNG.indexOf(jamo);

        if (choIdx === -1 && jungIdx !== -1 && CHO.includes(lastChar)) {
            const c = CHO.indexOf(lastChar);
            const syllable = String.fromCharCode(0xac00 + c * 588 + jungIdx * 28);
            input.value = before.slice(0, -1) + syllable + after;
            input.setSelectionRange(pos, pos);
            dispatchInputEvents(input);
            return;
        }

        if (code >= 0xac00 && code <= 0xd7a3) {
            const offset = code - 0xac00;
            const jongCurrent = offset % 28;
            const jongNew = JONG.indexOf(jamo);
            if (jongCurrent === 0 && jongNew > 0) {
                const syllable = String.fromCharCode(code + jongNew);
                input.value = before.slice(0, -1) + syllable + after;
                input.setSelectionRange(pos, pos);
                dispatchInputEvents(input);
                return;
            }
        }

        insertText(jamo);
    }

    function updatePinyinCandidates() {
        if (!pinyinBufferEl || !candidatesEl) return;
        pinyinBufferEl.textContent = pinyinBuffer || '_';
        candidatesEl.innerHTML = '';

        if (!pinyinBuffer) return;

        const exact = PINYIN_DICT[pinyinBuffer] || [];
        const prefixMatches = [];

        if (exact.length === 0) {
            Object.keys(PINYIN_DICT).forEach((key) => {
                if (key.startsWith(pinyinBuffer)) {
                    prefixMatches.push(...PINYIN_DICT[key].slice(0, 3));
                }
            });
        }

        const list = [...new Set([...exact, ...prefixMatches])].slice(0, 18);

        list.forEach((hanzi) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'vk-osk-cand-btn';
            btn.textContent = hanzi;
            btn.addEventListener('mousedown', (e) => {
                e.preventDefault();
                insertText(hanzi);
                pinyinBuffer = '';
                updatePinyinCandidates();
            });
            candidatesEl.appendChild(btn);
        });
    }

    function handleBackspace() {
        if (layoutSelect.value === 'mandarin' && pinyinBuffer.length > 0) {
            pinyinBuffer = pinyinBuffer.slice(0, -1);
            updatePinyinCandidates();
            return;
        }

        const input = getTargetInput();
        if (!input) return;
        input.focus();
        const start = input.selectionStart ?? input.value.length;
        const end = input.selectionEnd ?? input.value.length;

        if (start !== end) {
            input.value = input.value.slice(0, start) + input.value.slice(end);
            input.setSelectionRange(start, start);
        } else if (start > 0) {
            const chars = Array.from(input.value.slice(0, start));
            chars.pop();
            const nextLeft = chars.join('');
            input.value = nextLeft + input.value.slice(end);
            input.setSelectionRange(nextLeft.length, nextLeft.length);
        }
        dispatchInputEvents(input);
    }

    function renderKeyboard(layoutKey) {
        const rows = LAYOUTS[layoutKey] || LAYOUTS.mandarin;
        keysContainer.innerHTML = '';

        const isMandarinIme = layoutKey === 'mandarin';
        if (pinyinBar) {
            pinyinBar.classList.toggle('d-none', !isMandarinIme);
        }
        pinyinBuffer = '';
        updatePinyinCandidates();

        rows.forEach((rowChars) => {
            const rowDiv = document.createElement('div');
            rowDiv.className = 'vk-osk-row';

            rowChars.forEach((ch) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'vk-osk-key';
                btn.textContent = ch;
                btn.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    if (isMandarinIme && /^[a-z]$/.test(ch)) {
                        pinyinBuffer += ch;
                        updatePinyinCandidates();
                    } else if (layoutKey === 'hangul') {
                        insertHangulJamo(ch);
                    } else {
                        insertText(ch);
                    }
                });
                rowDiv.appendChild(btn);
            });

            keysContainer.appendChild(rowDiv);
        });

        const actionRow = document.createElement('div');
        actionRow.className = 'vk-osk-row mb-0';

        const spaceBtn = document.createElement('button');
        spaceBtn.type = 'button';
        spaceBtn.className = 'vk-osk-key is-action is-space';
        spaceBtn.textContent = 'Spasi';
        spaceBtn.addEventListener('mousedown', (e) => {
            e.preventDefault();
            if (isMandarinIme && pinyinBuffer) {
                const firstCand = candidatesEl.querySelector('.vk-osk-cand-btn');
                if (firstCand) {
                    insertText(firstCand.textContent);
                    pinyinBuffer = '';
                    updatePinyinCandidates();
                    return;
                }
            }
            insertText(' ');
        });

        const backBtn = document.createElement('button');
        backBtn.type = 'button';
        backBtn.className = 'vk-osk-key is-action';
        backBtn.innerHTML = '<i class="bi bi-backspace me-1"></i> Hapus';
        backBtn.addEventListener('mousedown', (e) => {
            e.preventDefault();
            handleBackspace();
        });

        actionRow.appendChild(spaceBtn);
        actionRow.appendChild(backBtn);
        keysContainer.appendChild(actionRow);
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', () => {
            dock.classList.toggle('d-none');
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            dock.classList.add('d-none');
        });
    }

    if (clearBufferBtn) {
        clearBufferBtn.addEventListener('click', () => {
            pinyinBuffer = '';
            updatePinyinCandidates();
        });
    }

    layoutSelect.addEventListener('change', () => {
        renderKeyboard(layoutSelect.value);
    });

    // Auto-sinkron jika halaman punya dropdown pilih bahasa (id="fcLanguageSelect" atau name="language")
    const langSelect = document.getElementById('fcLanguageSelect') || document.querySelector('select[name="language"]');
    if (langSelect) {
        langSelect.addEventListener('change', () => {
            const val = langSelect.value.toLowerCase();
            let target = null;
            if (val.includes('mandarin') || val.includes('china')) target = 'mandarin';
            else if (val.includes('jepang') || val.includes('japan')) target = 'hiragana';
            else if (val.includes('korea')) target = 'hangul';
            else if (val.includes('arab')) target = 'arab';
            else if (val.includes('rusia')) target = 'rusia';
            else if (['jerman', 'prancis', 'spanyol', 'italia', 'belanda'].some((l) => val.includes(l))) target = 'europe';

            if (target) {
                layoutSelect.value = target;
                renderKeyboard(target);
            }
        });
    }

    renderKeyboard(layoutSelect.value);
}
