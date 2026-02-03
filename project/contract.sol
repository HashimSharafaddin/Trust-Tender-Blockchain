// SPDX-License-Identifier: MIT
pragma solidity 0.8.19;



error TrustTender__NotAdmin();
error TrustTender__Paused();
error TrustTender__AlreadyPaused();
error TrustTender__NotPaused();
error TrustTender__ZeroAddress();
error TrustTender__ProjectNotFound();
error TrustTender__ProjectAlreadyOpened();
error TrustTender__DeadlineNotPassed();
error TrustTender__AlreadyClosed();
error TrustTender__NoBids();
error TrustTender__BiddingClosed();
error TrustTender__DeadlinePassed();
error TrustTender__AlreadyBid();
error TrustTender__AmountOutOfRange();
error TrustTender__ZeroBidHash();
error TrustTender__ZeroTechnicalHash();
error TrustTender__MaxBidsReached();
error TrustTender__NoBid();
error TrustTender__LengthMismatch();
error TrustTender__InvalidLength();
error TrustTender__SameAdmin();
error TrustTender__NotPendingAdmin();
error TrustTender__NoValidWinner();
error TrustTender__InvalidProjectId();
error TrustTender__Exists();
error TrustTender__DeadlineTooSoon();
error TrustTender__MinAmountZero();
error TrustTender__InvalidRange();
error TrustTender__InvalidIndex();
error TrustTender__Reentrant();
error TrustTender__NotOpened();
error TrustTender__WinnerExists();
error TrustTender__ProjectInfoMismatch();

contract TrustTender {
    address public admin;
    address public pendingAdmin;

    uint256 public constant MAX_BIDS_PER_PROJECT = 1000;
    uint256 public constant MAX_BATCH_SIZE = 50;
    uint256 public constant MIN_DEADLINE_OFFSET = 1 hours;

    // Reentrancy guard (simple)
    uint256 private constant _NOT_ENTERED = 1;
    uint256 private constant _ENTERED = 2;
    uint256 private _status;

    bool public paused;

    struct Project {
        uint256 projectId;      // Laravel project id
        uint256 deadline;       // unix timestamp
        uint256 minAmount;      // inclusive
        uint256 maxAmount;      // inclusive
        address clientAddress;  // client wallet
        bytes32 projectInfoHash;// SHA-256 of title/description/attachment URL(s)
        uint256 createdAt;      // creation time
        bool isOpened;          // opened after deadline
        bool isClosed;          // closed for new bids
    }

    struct Bid {
        bytes32 bidHash;         // SHA-256 of encrypted file bytes (or keccak if you choose)
        bytes32 technicalHash;   // SHA-256 of normalized conditions JSON
        address bidder;          // contractor wallet
        uint256 amount;          // bid amount
        uint256 timestamp;       // submission timestamp
        bool isValid;            // admin can invalidate (optional)
        bool technicalMatched;   // admin sets true/false
        uint8 technicalStatus;   // 0=pending,1=matched,2=not matched
        bool isVerified;         // admin can mark as verified (optional)
    }

    mapping(uint256 => Project) public projects;
    mapping(uint256 => Bid[]) public projectBids;
    mapping(uint256 => address) public winners;

    // projectId => bidder => (index + 1). 0 means "no bid"
    mapping(uint256 => mapping(address => uint256)) private bidderBidIndexPlusOne;
    mapping(uint256 => mapping(address => bool)) public hasSubmittedBid;

    event ProjectCreated(
        uint256 indexed projectId,
        address indexed clientAddress,
        uint256 deadline,
        uint256 minAmount,
        uint256 maxAmount,
        bytes32 projectInfoHash
    );

    event BidSubmitted(
        uint256 indexed projectId,
        address indexed bidder,
        bytes32 bidHash,
        bytes32 technicalHash,
        uint256 amount,
        uint256 timestamp
    );

    event ProjectClosed(uint256 indexed projectId, uint256 timestamp);
    event ProjectOpened(uint256 indexed projectId, uint256 timestamp);

    event WinnerSelected(
        uint256 indexed projectId,
        address indexed winner,
        uint256 winningAmount,
        bytes32 winningBidHash
    );

    event TechnicalEvaluationUpdated(uint256 indexed projectId, address indexed bidder, bool matched);
    event BidValidityUpdated(uint256 indexed projectId, address indexed bidder, bool isValid);
    event BidVerified(uint256 indexed projectId, address indexed bidder, bool isVerified);

    event AdminTransferStarted(address indexed oldAdmin, address indexed newAdmin);
    event AdminTransferred(address indexed oldAdmin, address indexed newAdmin);

    event Paused(address indexed account);
    event Unpaused(address indexed account);

    modifier onlyAdmin() {
        if (msg.sender != admin) revert TrustTender__NotAdmin();
        _;
    }

    modifier nonReentrant() {
        if (_status == _ENTERED) revert TrustTender__Reentrant();
        _status = _ENTERED;
        _;
        _status = _NOT_ENTERED;
    }

    modifier whenNotPaused() {
        if (paused) revert TrustTender__Paused();
        _;
    }

    modifier validAddress(address a) {
        if (a == address(0)) revert TrustTender__ZeroAddress();
        _;
    }

    modifier projectExists(uint256 projectId) {
        if (projects[projectId].projectId == 0) revert TrustTender__ProjectNotFound();
        _;
    }

    modifier projectNotOpened(uint256 projectId) {
        if (projects[projectId].isOpened) revert TrustTender__ProjectAlreadyOpened();
        _;
    }

    modifier onlyClientOrAdmin(uint256 projectId) {
        if (msg.sender != admin && msg.sender != projects[projectId].clientAddress) revert TrustTender__NotAdmin();
        _;
    }

    modifier onlyClient(uint256 projectId) {
        if (msg.sender != projects[projectId].clientAddress) revert TrustTender__NotAdmin();
        _;
    }

    constructor() public {
        admin = msg.sender;
        _status = _NOT_ENTERED;
        paused = false;
        emit AdminTransferred(address(0), msg.sender);
    }

    // -------------------------
    // Admin controls
    // -------------------------

    function pause() external onlyAdmin {
        if (paused) revert TrustTender__AlreadyPaused();
        paused = true;
        emit Paused(msg.sender);
    }

    function unpause() external onlyAdmin {
        if (!paused) revert TrustTender__NotPaused();
        paused = false;
        emit Unpaused(msg.sender);
    }

    // Two-step admin transfer (recommended by scanners)
    function startAdminTransfer(address newAdmin) external onlyAdmin validAddress(newAdmin) {
        if (newAdmin == admin) revert TrustTender__SameAdmin();
        pendingAdmin = newAdmin;
        emit AdminTransferStarted(admin, newAdmin);
    }

    function acceptAdminTransfer() external {
        if (msg.sender != pendingAdmin) revert TrustTender__NotPendingAdmin();
        address old = admin;
        admin = pendingAdmin;
        pendingAdmin = address(0);
        emit AdminTransferred(old, admin);
    }

    // -------------------------
    // Project lifecycle
    // -------------------------

    function createProject(
        uint256 projectId,
        address clientAddress,
        uint256 deadline,
        uint256 minAmount,
        uint256 maxAmount,
        bytes32 projectInfoHash
    )
        external
        nonReentrant
        whenNotPaused
        validAddress(clientAddress)
    {
        // Client must create their own project; admin can also create on behalf.
        if (msg.sender != admin && msg.sender != clientAddress) revert TrustTender__NotAdmin();
        if (projectId == 0) revert TrustTender__InvalidProjectId();
        if (projects[projectId].projectId != 0) revert TrustTender__Exists();
        if (deadline <= block.timestamp + MIN_DEADLINE_OFFSET) revert TrustTender__DeadlineTooSoon();
        if (minAmount == 0) revert TrustTender__MinAmountZero();
        if (maxAmount < minAmount) revert TrustTender__InvalidRange();
        if (projectInfoHash == bytes32(0)) revert TrustTender__ProjectInfoMismatch();

        projects[projectId] = Project({
            projectId: projectId,
            deadline: deadline,
            minAmount: minAmount,
            maxAmount: maxAmount,
            clientAddress: clientAddress,
            projectInfoHash: projectInfoHash,
            createdAt: block.timestamp,
            isOpened: false,
            isClosed: false
        });

        emit ProjectCreated(projectId, clientAddress, deadline, minAmount, maxAmount, projectInfoHash);
    }

    function closeProject(uint256 projectId) external onlyAdmin projectExists(projectId) {
        Project storage p = projects[projectId];
        if (block.timestamp < p.deadline) revert TrustTender__DeadlineNotPassed();
        if (p.isClosed) revert TrustTender__AlreadyClosed();
        p.isClosed = true;
        emit ProjectClosed(projectId, block.timestamp);
    }

    /**
     * @dev Open project after deadline. Callable by admin or project client (decentralized).
     *      Auto-closes if not already closed.
     */
    function openProject(uint256 projectId, bytes32 projectInfoHash) external onlyClientOrAdmin(projectId) projectExists(projectId) nonReentrant {
        Project storage p = projects[projectId];
        if (block.timestamp < p.deadline) revert TrustTender__DeadlineNotPassed();
        if (p.isOpened) revert TrustTender__ProjectAlreadyOpened();
        if (projectBids[projectId].length == 0) revert TrustTender__NoBids();
        if (p.projectInfoHash != projectInfoHash) revert TrustTender__ProjectInfoMismatch();

        if (!p.isClosed) {
            p.isClosed = true;
            emit ProjectClosed(projectId, block.timestamp);
        }

        p.isOpened = true;
        emit ProjectOpened(projectId, block.timestamp);
    }

    // -------------------------
    // Bid submission & evaluation
    // -------------------------

    function submitBid(
        uint256 projectId,
        bytes32 bidHash,
        bytes32 technicalHash,
        uint256 amount
    )
        external
        projectExists(projectId)
        nonReentrant
        whenNotPaused
    {
        Project storage p = projects[projectId];

        if (p.isClosed) revert TrustTender__BiddingClosed();
        if (block.timestamp >= p.deadline) revert TrustTender__DeadlinePassed();
        if (hasSubmittedBid[projectId][msg.sender]) revert TrustTender__AlreadyBid();
        if (amount < p.minAmount || amount > p.maxAmount) revert TrustTender__AmountOutOfRange();
        if (bidHash == bytes32(0)) revert TrustTender__ZeroBidHash();
        if (technicalHash == bytes32(0)) revert TrustTender__ZeroTechnicalHash();
        if (projectBids[projectId].length >= MAX_BIDS_PER_PROJECT) revert TrustTender__MaxBidsReached();

        uint256 bidIndex = projectBids[projectId].length;

        projectBids[projectId].push(Bid({
            bidHash: bidHash,
            technicalHash: technicalHash,
            bidder: msg.sender,
            amount: amount,
            timestamp: block.timestamp,
            isValid: true,
            technicalMatched: false,
            technicalStatus: 0,
            isVerified: false
        }));

        bidderBidIndexPlusOne[projectId][msg.sender] = bidIndex + 1;
        hasSubmittedBid[projectId][msg.sender] = true;

        emit BidSubmitted(projectId, msg.sender, bidHash, technicalHash, amount, block.timestamp);
    }

    function updateTechnicalEvaluation(
        uint256 projectId,
        address bidder,
        bool matched
    )
        external
        onlyClient(projectId)
        projectExists(projectId)
        projectNotOpened(projectId)
        validAddress(bidder)
    {
        uint256 idxPlusOne = bidderBidIndexPlusOne[projectId][bidder];
        if (idxPlusOne == 0) revert TrustTender__NoBid();

        uint256 idx = idxPlusOne - 1;
        projectBids[projectId][idx].technicalMatched = matched;
        projectBids[projectId][idx].technicalStatus = matched ? 1 : 2;

        emit TechnicalEvaluationUpdated(projectId, bidder, matched);
    }

    function batchUpdateTechnicalEvaluation(
        uint256 projectId,
        address[] calldata bidders,
        bool[] calldata matched
    )
        external
        onlyClient(projectId)
        projectExists(projectId)
        projectNotOpened(projectId)
    {
        if (bidders.length != matched.length) revert TrustTender__LengthMismatch();
        if (bidders.length == 0 || bidders.length > MAX_BATCH_SIZE) revert TrustTender__InvalidLength();

        for (uint256 i = 0; i < bidders.length; ) {
            address b = bidders[i];
            if (b == address(0)) revert TrustTender__ZeroAddress();

            uint256 idxPlusOne = bidderBidIndexPlusOne[projectId][b];
            if (idxPlusOne == 0) revert TrustTender__NoBid();

            uint256 idx = idxPlusOne - 1;
            projectBids[projectId][idx].technicalMatched = matched[i];
            projectBids[projectId][idx].technicalStatus = matched[i] ? 1 : 2;

            emit TechnicalEvaluationUpdated(projectId, b, matched[i]);

            unchecked { ++i; }
        }
    }

    // Optional admin controls (helps some scanners + operational needs)
    function setBidValidity(uint256 projectId, address bidder, bool isValid)
        external
        onlyAdmin
        projectExists(projectId)
        validAddress(bidder)
    {
        uint256 idxPlusOne = bidderBidIndexPlusOne[projectId][bidder];
        if (idxPlusOne == 0) revert TrustTender__NoBid();
        projectBids[projectId][idxPlusOne - 1].isValid = isValid;
        emit BidValidityUpdated(projectId, bidder, isValid);
    }

    function setBidVerified(uint256 projectId, address bidder, bool isVerified)
        external
        onlyAdmin
        projectExists(projectId)
        validAddress(bidder)
    {
        uint256 idxPlusOne = bidderBidIndexPlusOne[projectId][bidder];
        if (idxPlusOne == 0) revert TrustTender__NoBid();
        projectBids[projectId][idxPlusOne - 1].isVerified = isVerified;
        emit BidVerified(projectId, bidder, isVerified);
    }

    // -------------------------
    // Winner selection
    // -------------------------

    /**
     * @dev Select winner: lowest compliant bid. Callable by admin or project client (decentralized).
     *      Excludes bids where technicalMatched == false (DB technical_status != 1 / MATCHED).
     */
    function selectWinner(uint256 projectId)
        external
        onlyClientOrAdmin(projectId)
        projectExists(projectId)
        nonReentrant
        returns (address)
    {
        Project storage p = projects[projectId];
        if (!p.isOpened) revert TrustTender__NotOpened();
        if (winners[projectId] != address(0)) revert TrustTender__WinnerExists();

        Bid[] storage bids = projectBids[projectId];
        if (bids.length == 0) revert TrustTender__NoBids();

        address selectedWinner = address(0);
        uint256 lowestAmount = type(uint256).max;
        uint256 earliestTimestamp = type(uint256).max;
        bytes32 winningBidHash;

        for (uint256 i = 0; i < bids.length; ) {
            Bid storage bid = bids[i];

            // Winner rule: only bids with technicalStatus == 1 (matched)
            if (bid.isValid && bid.technicalStatus == 1) {
                if (
                    bid.amount < lowestAmount ||
                    (bid.amount == lowestAmount && bid.timestamp < earliestTimestamp)
                ) {
                    lowestAmount = bid.amount;
                    earliestTimestamp = bid.timestamp;
                    selectedWinner = bid.bidder;
                    winningBidHash = bid.bidHash;
                }
            }

            unchecked { ++i; }
        }

        if (selectedWinner == address(0)) revert TrustTender__NoValidWinner();

        winners[projectId] = selectedWinner;
        emit WinnerSelected(projectId, selectedWinner, lowestAmount, winningBidHash);

        return selectedWinner;
    }

    /**
     * @dev Open project and select winner in a single transaction.
     *      Combines openProject + selectWinner logic to save gas and reduce user friction.
     *      Reverts if no valid winner is found (no bids with technicalStatus == 1).
     *      Callable by admin or project client (decentralized).
     */
    function openProjectAndSelectWinner(uint256 projectId, bytes32 projectInfoHash)
        external
        onlyClientOrAdmin(projectId)
        projectExists(projectId)
        nonReentrant
        returns (address)
    {
        Project storage p = projects[projectId];

        // --- openProject checks ---
        if (block.timestamp < p.deadline) revert TrustTender__DeadlineNotPassed();
        if (p.isOpened) revert TrustTender__ProjectAlreadyOpened();
        if (p.projectInfoHash != projectInfoHash) revert TrustTender__ProjectInfoMismatch();

        Bid[] storage bids = projectBids[projectId];
        if (bids.length == 0) revert TrustTender__NoBids();

        // --- selectWinner logic (find lowest valid matched bid) ---
        address selectedWinner = address(0);
        uint256 lowestAmount = type(uint256).max;
        uint256 earliestTimestamp = type(uint256).max;
        bytes32 winningBidHash;

        for (uint256 i = 0; i < bids.length; ) {
            Bid storage bid = bids[i];

            // Winner rule: only bids with technicalStatus == 1 (matched) and isValid
            if (bid.isValid && bid.technicalStatus == 1) {
                if (
                    bid.amount < lowestAmount ||
                    (bid.amount == lowestAmount && bid.timestamp < earliestTimestamp)
                ) {
                    lowestAmount = bid.amount;
                    earliestTimestamp = bid.timestamp;
                    selectedWinner = bid.bidder;
                    winningBidHash = bid.bidHash;
                }
            }

            unchecked { ++i; }
        }

        // Revert if no valid winner - prevents opening a project that cannot be settled
        if (selectedWinner == address(0)) revert TrustTender__NoValidWinner();

        // --- Apply state changes (only after all checks pass) ---
        if (!p.isClosed) {
            p.isClosed = true;
            emit ProjectClosed(projectId, block.timestamp);
        }

        p.isOpened = true;
        emit ProjectOpened(projectId, block.timestamp);

        winners[projectId] = selectedWinner;
        emit WinnerSelected(projectId, selectedWinner, lowestAmount, winningBidHash);

        return selectedWinner;
    }

    // -------------------------
    // View helpers
    // -------------------------

    function getBidsCount(uint256 projectId) external view projectExists(projectId) returns (uint256) {
        return projectBids[projectId].length;
    }

    function getBid(uint256 projectId, uint256 bidIndex)
        external
        view
        projectExists(projectId)
        returns (
            bytes32 bidHash,
            bytes32 technicalHash,
            address bidder,
            uint256 amount,
            uint256 timestamp,
            bool isValid,
            bool technicalMatched,
            uint8 technicalStatus,
            bool isVerified
        )
    {
        if (bidIndex >= projectBids[projectId].length) revert TrustTender__InvalidIndex();
        Bid storage b = projectBids[projectId][bidIndex];
        return (b.bidHash, b.technicalHash, b.bidder, b.amount, b.timestamp, b.isValid, b.technicalMatched, b.technicalStatus, b.isVerified);
    }

    function getBidHashes(uint256 projectId, address bidder)
        external
        view
        projectExists(projectId)
        validAddress(bidder)
        returns (bytes32 bidHash, bytes32 technicalHash)
    {
        uint256 idxPlusOne = bidderBidIndexPlusOne[projectId][bidder];
        if (idxPlusOne == 0) revert TrustTender__NoBid();
        Bid storage b = projectBids[projectId][idxPlusOne - 1];
        return (b.bidHash, b.technicalHash);
    }
}
